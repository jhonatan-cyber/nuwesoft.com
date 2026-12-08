# Patrón a evitar: `as-child` anidado en triggers de popper (radix-vue / reka-ui)

## El bug

**Nunca anides dos primitivas `as-child` en la misma cadena de trigger.** Cuando un contenido posicionado (dropdown, select, popover, tooltip) resuelve su ancla, radix-vue/reka-ui reenvía la referencia del trigger a través de `as-child`. Con dos `as-child` encadenados, la referencia se pierde a mitad de cadena y **floating-ui nunca calcula la posición del popper**.

**Patrón PROHIBIDO** (esto rompe el ancla):

```html
<!-- ❌ NO: dos as-child encadenados entre el contenido y su trigger -->
<TooltipTrigger as-child>
  <DropdownMenuTrigger as-child>
    <Button>…</Button>
  </DropdownMenuTrigger>
</TooltipTrigger>
```

**Síntomas en runtime** (sin excepción visible):

- El menú abre pero se posiciona **fuera de pantalla**, atascado en el estado inicial de la animación (`translate(0, -200%)`).
- `--radix-popper-transform-origin` queda vacío (nunca se calculó).
- Los items existen en el DOM pero son inaccesibles al usuario.

## El patrón que funciona

Un solo `as-child` es seguro; el contenido posicionado queda **dentro** del trigger envolvente, y el foco de teclado se compensa manualmente cuando el envoltorio no es focusable:

```html
<!-- ✅ OK: tooltip fuera del dropdown; el span no es focusable, así que
     el tooltip se controla con v-model:open + focusin/focusout del botón real -->
<TooltipProvider :delay-duration="0">
  <Tooltip v-model:open="tooltipOpen">
    <TooltipTrigger as="span" class="inline-flex">
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button @focusin="openTooltip" @focusout="closeTooltip">…</Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent>…</DropdownMenuContent>
      </DropdownMenu>
    </TooltipTrigger>
    <TooltipContent>…</TooltipContent>
  </Tooltip>
</TooltipProvider>
```

Reglas generales:

1. **Máximo un `as-child` entre un contenido posicionado y su trigger.** `Button as-child > Link`, `TooltipTrigger as-child > div`, `DropdownMenuTrigger as-child > Button` o `DialogTrigger as-child > Button` son todos seguros por separado.
2. Si necesitas un tooltip sobre un dropdown (o cualquier trigger dentro de otro trigger), el trigger externo debe usar `as` (p. ej. `as="span"`) en vez de `as-child`, y el dropdown va dentro.
3. Si el envoltorio externo no es focusable (un `span`), el tooltip pierde el foco de teclado: añade `v-model:open` + `@focusin`/`@focusout` en el botón real.
4. `DialogTrigger as-child` no sufre este bug (el dialog no es popper-anclado, se centra), pero la misma regla de no anidar `as-child` aplica por consistencia.

## Auditoría del proyecto (agosto 2026)

| Componente | Uso | Estado |
|---|---|---|
| `DashboardLanguageSwitcher.vue` | Tooltip + DropdownMenu anidados | ⚠️ **Tenía el bug** — corregido con el patrón de arriba |
| `DashboardThemeSwitcher.vue` | `TooltipTrigger as-child > button` (único) | ✅ Seguro |
| `LanguageSwitcher.vue` (público) | `DropdownMenuTrigger as-child > Button` (único) | ✅ Seguro |
| `AuthenticatedLayout.vue` (perfil) | `DropdownMenuTrigger as-child > Button` (único) | ✅ Seguro |
| `Technologies/Index.vue` (acciones) | `DropdownMenuTrigger as-child > Button` (único) | ✅ Seguro |
| `Technologies/Index.vue` (modal) | `DialogTrigger as-child > Button` (único) | ✅ Seguro |
| `Servicios.vue` (logos + stack) | `TooltipTrigger as-child > div` (único) | ✅ Seguro |
| `Projects/Index.vue`, `Technologies/Index.vue`, `TechnologyForm.vue` (selects) | `SelectTrigger` directo (reka-ui), sin as-child | ✅ Seguro |
| `Welcome.vue`, `Portafolio.vue`, `PublicSiteHeader.vue`, `Servicios.vue` (CTAs) | `Button as-child > Link` (único) | ✅ Seguro |
| Paginación (`PaginationListItem as-child`) | Único as-child por item | ✅ Seguro |

**Nota sobre librerías:** el proyecto usa **dos** familias: `radix-vue` ^1.9 (dropdown-menu, tooltip, dialog, accordion) y `reka-ui` ^2.9 (select, switch) — reka-ui es el sucesor de radix-vue, ambas comparten la misma semántica de `as-child` y el mismo bug. Si migras componentes de radix-vue a reka-ui, la regla aplica igual.

## Cobertura de tests

La regresión está cubierta en `resources/js/Components/DashboardLanguageSwitcher.spec.js`: el test *"opens the dropdown menu from the span-wrapped trigger and positions it correctly"* abre el menú y verifica que el wrapper `[data-radix-popper-content-wrapper]` recibe su `transform: translate(...)` de floating-ui — exactamente lo que fallaba con el ancla rota. Si alguien reintroduce el anidamiento, este test falla.
