<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Locales;
use Illuminate\Http\Response;

/**
 * Files for search engines:
 *   /sitemap.xml  — every public page in every language, so Google finds them all
 *   /robots.txt   — where crawlers may go (not /admin) and where the sitemap is
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $projects = Project::published()->ordered()->get(['slug', 'updated_at']);
        $latest = $projects->max('updated_at');

        // [route name, parameters, lastmod, priority] — each page is listed once
        // per language, with links to its other languages (hreflang).
        $pages = [
            ['home', [], $latest, '1.0'],
            ['projects.index', [], $latest, '0.8'],
        ];
        foreach ($projects as $project) {
            $pages[] = ['projects.show', $project, $project->updated_at, '0.7'];
        }
        $pages[] = ['privacy', [], null, '0.3'];

        $urls = [];
        foreach ($pages as [$name, $parameters, $lastmod, $priority]) {
            $alternates = [];
            foreach (array_keys(Locales::all()) as $locale) {
                $alternates[$locale] = localized_route($name, $parameters, $locale);
            }
            foreach ($alternates as $loc) {
                $urls[] = ['loc' => $loc, 'lastmod' => $lastmod, 'priority' => $priority, 'alternates' => $alternates];
            }
        }

        return response()
            ->view('seo.sitemap', ['urls' => $urls, 'default' => Locales::default()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
