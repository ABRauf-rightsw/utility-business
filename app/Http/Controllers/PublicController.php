<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SubscriptionPlan;
use App\Services\PublicSeo;
use App\Services\SeoMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PublicController
{
    public function contact(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:200', 'message' => 'required|string|max:3000']);
        DB::table('inquiries')->insert([
            'email' => Crypt::encryptString($data['email']),
            'message' => Crypt::encryptString($data['message']),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect('/contact')->with('notice', 'Your message was saved for the platform owner.');
    }

    public function inbox()
    {
        return view('inbox', ['messages' => DB::table('inquiries')->latest('id')->paginate(15)]);
    }

    public function home()
    {
        return view('home', ['plans' => SubscriptionPlan::published(), 'posts' => Post::published()->with('cover')->latest('published_at')->latest('id')->limit(3)->get(), 'intro' => DB::table('pages')->whereSlug('home')->value('body')]);
    }

    public function pricing()
    {
        return view('pricing', ['plans' => SubscriptionPlan::published(), 'page' => DB::table('pages')->whereSlug('pricing')->firstOrFail()]);
    }

    public function page(string $slug)
    {
        $page = DB::table('pages')->whereSlug($slug)->firstOrFail();
        $path = PublicSeo::path($page->slug);
        if ('/'.request()->path() !== $path) {
            return redirect($path, 301);
        }

        return view('article', compact('page'));
    }

    public function sitemap()
    {
        $xml = new \SimpleXMLElement('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>');
        $seen = [];
        foreach (SeoMeta::inventory(true) as $item) {
            if (isset($seen[$item['path']])) {
                continue;
            }
            $seen[$item['path']] = true;
            $url = $xml->addChild('url');
            $url->addChild('loc', PublicSeo::url($item['path']));
            if ($item['updated']) {
                $url->addChild('lastmod', Carbon::parse($item['updated'])->toDateString());
            }
        }

        return response($xml->asXML(), 200, ['Content-Type' => 'application/xml']);
    }
}
