<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class RssFeedController extends Controller
{
    public function __invoke(): Response
    {
        $posts = Post::published()
            ->latest()
            ->limit(20)
            ->get();

        $xml = $this->buildFeed($posts);

        return response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
        ]);
    }

    private function buildFeed($posts): string
    {
        $siteName = config('app.name', 'NUWESOFT');
        $siteUrl = url('/');
        $now = now()->toRfc2822String();

        $items = $posts->map(function ($post) use ($siteUrl) {
            $postUrl = $siteUrl . '/blog/' . $post->slug;
            $pubDate = $post->created_at->toRfc2822String();
            $description = e(strip_tags($post->excerpt ?: substr(strip_tags($post->content), 0, 300)));

            $categories = '';
            if ($post->category) {
                $categories = "\n      <category>" . e($post->category) . "</category>";
            }

            $enclosure = '';
            if ($post->cover_image) {
                $enclosure = "\n      <enclosure url=\"" . e($post->cover_image) . "\" type=\"image/jpeg\" />";
            }

            return <<<XML
      <item>
        <title><![CDATA[{$post->title}]]></title>
        <link>{$postUrl}</link>
        <guid isPermaLink="true">{$postUrl}</guid>
        <description><![CDATA[{$description}]]></description>
        <pubDate>{$pubDate}</pubDate>{$categories}{$enclosure}
      </item>
XML;
        })->implode("\n");

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>{$siteName} Blog</title>
    <link>{$siteUrl}</link>
    <description>Engineering articles, case studies, and technical perspectives from the {$siteName} team.</description>
    <language>en-us</language>
    <lastBuildDate>{$now}</lastBuildDate>
    <atom:link href="{$siteUrl}/feed.xml" rel="self" type="application/rss+xml" />
{$items}
  </channel>
</rss>
XML;
    }
}
