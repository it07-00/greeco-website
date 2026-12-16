<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Support\SitemapRoutes;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticRoutes = SitemapRoutes::static();

        $services = Service::query()
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->orderBy('sort_order')
            ->get();

        $courses = Course::query()
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->orderBy('sort_order')
            ->get();

        $posts = Post::query()
            ->published()
            ->where('is_indexable', true)
            ->latest('published_at')
            ->get(['slug', 'canonical_url', 'updated_at'])
            ->filter(function (Post $post): bool {
                if (blank($post->canonical_url)) {
                    return true;
                }

                $local = route('slug.show', $post->slug);

                return preg_replace('~^http://~', 'https://', $post->canonical_url)
                    === preg_replace('~^http://~', 'https://', $local);
            });

        $projects = Project::query()
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->orderBy('sort_order')
            ->get();

        $pages = Page::query()
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->whereNotIn('slug', SitemapRoutes::staticPageSlugs())
            ->orderBy('sort_order')
            ->get();

        return response()
            ->view('sitemap.index', compact('staticRoutes', 'services', 'courses', 'posts', 'projects', 'pages'))
            ->header('Content-Type', 'text/xml');
    }
}
