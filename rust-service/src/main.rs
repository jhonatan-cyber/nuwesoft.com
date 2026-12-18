use axum::{
    extract::State,
    http::StatusCode,
    routing::{get, post},
    Json, Router,
};
use base64::{engine::general_purpose::STANDARD, Engine as _};
use headless_chrome::{protocol::cdp::Page, Browser, LaunchOptions};
use image::ImageReader;
use serde::{Deserialize, Serialize};
use std::{io::Cursor, net::SocketAddr, sync::Arc};
use url::Url;

#[derive(Clone)]
struct AppState {
    chrome_path: Option<String>,
}

#[derive(Deserialize)]
struct CaptureField {
    #[serde(rename = "type")]
    field_type: String,
    value: Option<String>,
}

#[derive(Deserialize)]
struct CaptureRequest {
    url: String,
    #[serde(default)]
    fields: Vec<CaptureField>,
}

#[derive(Serialize)]
struct CaptureResponse {
    captures: Vec<Capture>,
    final_url: String,
    pages_captured: usize,
}

#[derive(Serialize)]
struct Capture {
    name: String,
    url: String,
    mime_type: String,
    base64: String,
}

#[derive(Deserialize)]
struct OptimizeRequest {
    data: String,
    #[serde(default = "default_width")]
    max_width: u32,
    #[serde(default = "default_height")]
    max_height: u32,
    #[serde(default = "default_quality")]
    quality: u8,
}

fn default_width() -> u32 {
    1600
}

fn default_height() -> u32 {
    1600
}

fn default_quality() -> u8 {
    82
}

#[derive(Serialize)]
struct OptimizeResponse {
    data: String,
    mime_type: String,
    width: u32,
    height: u32,
}

#[derive(Serialize)]
struct HealthResponse {
    status: &'static str,
    service: &'static str,
}

#[derive(Serialize)]
struct ErrorResponse {
    error: String,
}

async fn health(State(_): State<Arc<AppState>>) -> Json<HealthResponse> {
    Json(HealthResponse {
        status: "ok",
        service: "nuwesoft-rust",
    })
}

fn validate_url(raw: &str) -> Result<Url, String> {
    let url = Url::parse(raw).map_err(|_| "URL inválida.".to_string())?;
    if !matches!(url.scheme(), "http" | "https") {
        return Err("Solo se permiten URLs HTTP o HTTPS.".to_string());
    }
    if url.username() != "" || url.password().is_some() {
        return Err("Las credenciales dentro de la URL no están permitidas.".to_string());
    }
    Ok(url)
}

async fn capture(
    State(state): State<Arc<AppState>>,
    Json(request): Json<CaptureRequest>,
) -> Result<Json<CaptureResponse>, (StatusCode, Json<ErrorResponse>)> {
    let url = validate_url(&request.url).map_err(|message| {
        (
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(ErrorResponse { error: message }),
        )
    })?;
    if url.host_str().is_some() {
        // Laravel already validates public hosts. This guard rejects loopback-style
        // hosts even when the Rust service is called directly.
        let host = url.host_str().unwrap_or_default().to_lowercase();
        if matches!(host.as_str(), "localhost" | "127.0.0.1" | "::1") {
            return Err((
                StatusCode::UNPROCESSABLE_ENTITY,
                Json(ErrorResponse {
                    error: "La URL apunta a una red privada o reservada.".to_string(),
                }),
            ));
        }
    }

    let mut launch = LaunchOptions::default();
    launch.headless = true;
    launch.sandbox = false;
    launch.ignore_certificate_errors = false;
    if let Some(path) = &state.chrome_path {
        launch.path = Some(path.into());
    }

    let browser = Browser::new(launch).map_err(|error| {
        (
            StatusCode::BAD_GATEWAY,
            Json(ErrorResponse {
                error: format!("No se pudo iniciar Chrome: {error}"),
            }),
        )
    })?;
    let tab = browser.new_tab().map_err(|error| {
        (
            StatusCode::BAD_GATEWAY,
            Json(ErrorResponse {
                error: format!("No se pudo crear la pestaña: {error}"),
            }),
        )
    })?;

    tab.navigate_to(url.as_str())
        .and_then(|_| tab.wait_until_navigated())
        .map_err(|error| {
            (
                StatusCode::BAD_GATEWAY,
                Json(ErrorResponse {
                    error: format!("No se pudo navegar al sitio: {error}"),
                }),
            )
        })?;

    for (index, field) in request.fields.iter().enumerate() {
        if let Some(value) = &field.value {
            let selector = format!("input[type=\"{}\"]", field.field_type);
            if let Ok(node) = tab.find_elements(&selector) {
                if let Some(element) = node.get(index) {
                    let _ = element.click();
                    let _ = element.type_into(value);
                }
            }
        }
    }

    if request.fields.iter().any(|field| field.value.is_some()) {
        if let Ok(submit) = tab.find_element("button[type=\"submit\"]") {
            let _ = submit.click();
        }
    }

    let jpeg = tab
        .capture_screenshot(
            Page::CaptureScreenshotFormatOption::Jpeg,
            Some(72),
            None,
            true,
        )
        .map_err(|error| {
            (
                StatusCode::BAD_GATEWAY,
                Json(ErrorResponse {
                    error: format!("No se pudo capturar la página: {error}"),
                }),
            )
        })?;
    let final_url = tab.get_url();
    let name = match url.path().trim_matches('/') {
        "" => "inicio".to_string(),
        path => path.replace('/', "-").chars().take(80).collect(),
    };

    let captures = vec![Capture {
        name,
        url: final_url.clone(),
        mime_type: "image/jpeg".to_string(),
        base64: STANDARD.encode(jpeg),
    }];
    let pages_captured = captures.len();

    Ok(Json(CaptureResponse {
        captures,
        final_url,
        pages_captured,
    }))
}

async fn optimize(
    Json(request): Json<OptimizeRequest>,
) -> Result<Json<OptimizeResponse>, (StatusCode, Json<ErrorResponse>)> {
    let bytes = STANDARD.decode(request.data.as_bytes()).map_err(|_| {
        (
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(ErrorResponse {
                error: "El contenido base64 no es válido.".to_string(),
            }),
        )
    })?;
    let image = ImageReader::new(Cursor::new(bytes))
        .with_guessed_format()
        .map_err(|_| {
            (
                StatusCode::UNPROCESSABLE_ENTITY,
                Json(ErrorResponse {
                    error: "No se pudo leer la imagen.".to_string(),
                }),
            )
        })?
        .decode()
        .map_err(|_| {
            (
                StatusCode::UNPROCESSABLE_ENTITY,
                Json(ErrorResponse {
                    error: "El formato de imagen no es compatible.".to_string(),
                }),
            )
        })?;

    let resized = image.thumbnail(request.max_width.max(1), request.max_height.max(1));
    let (width, height) = (resized.width(), resized.height());
    let mut output = Cursor::new(Vec::new());

    resized
        .write_with_encoder(image::codecs::jpeg::JpegEncoder::new_with_quality(
            &mut output,
            request.quality.clamp(40, 95),
        ))
        .map_err(|error| {
            (
                StatusCode::INTERNAL_SERVER_ERROR,
                Json(ErrorResponse {
                    error: format!("No se pudo optimizar la imagen: {error}"),
                }),
            )
        })?;

    Ok(Json(OptimizeResponse {
        data: STANDARD.encode(output.into_inner()),
        mime_type: "image/jpeg".to_string(),
        width,
        height,
    }))
}

#[tokio::main]
async fn main() {
    let state = Arc::new(AppState {
        chrome_path: std::env::var("CHROME_PATH").ok(),
    });
    let app = Router::new()
        .route("/health", get(health))
        .route("/v1/capture", post(capture))
        .route("/v1/images/optimize", post(optimize))
        .with_state(state);

    let host = std::env::var("RUST_SERVICE_HOST").unwrap_or_else(|_| "127.0.0.1".to_string());
    let port = std::env::var("RUST_SERVICE_PORT")
        .ok()
        .and_then(|value| value.parse().ok())
        .unwrap_or(8091);
    let address: SocketAddr = format!("{host}:{port}")
        .parse()
        .expect("RUST_SERVICE_HOST/RUST_SERVICE_PORT inválidos");

    axum::serve(tokio::net::TcpListener::bind(address).await.unwrap(), app)
        .await
        .unwrap();
}
