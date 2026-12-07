<?php

namespace App\Http\Controllers;

use App\Support\BusinevoCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketingController extends Controller
{
    public function home(): View
    {
        return view('marketing.home', [
            'featureGroups' => BusinevoCatalog::featureGroups(),
            'integrations' => BusinevoCatalog::integrationsList(),
        ]);
    }

    public function features(): View
    {
        return view('marketing.features', [
            'featureGroups' => BusinevoCatalog::featureGroups(),
        ]);
    }

    public function featureDetail(string $slug): View
    {
        $groups = BusinevoCatalog::featureGroups();
        $found = null;
        $groupLabel = null;

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                if ($item['slug'] === $slug) {
                    $found = $item;
                    $groupLabel = $group['label'];
                    break 2;
                }
            }
        }

        abort_if(! $found, 404);

        return view('marketing.feature-detail', [
            'feature' => $found,
            'groupLabel' => $groupLabel,
            'featureGroups' => $groups,
        ]);
    }

    public function integrations(): View
    {
        return view('marketing.integrations', [
            'integrations' => BusinevoCatalog::integrationsList(),
        ]);
    }

    public function pricing(): View
    {
        return view('marketing.pricing');
    }

    public function watchDemo(): View
    {
        return view('marketing.watch-demo');
    }

    public function claude(): View
    {
        return view('marketing.claude');
    }

    public function contact(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string|max:120',
                'email' => 'required|email',
                'message' => 'required|string|max:2000',
            ]);

            return back()->with('status', 'Thanks! Our team received your message and will respond within 2 working hours.');
        }

        return view('marketing.contact');
    }
}
