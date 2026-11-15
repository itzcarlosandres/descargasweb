<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\BrokenLinkReport;
use App\Models\Category;
use App\Models\Review;
use App\Models\SearchLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\AI\ContentGeneratorService;
use App\Services\AI\DeepSeekService;
use App\Services\AI\GeminiService;
use App\Services\LinkHealth\AutoLinkHealerService;
use App\Services\LinkHealth\LinkHealthCheckerService;
use App\Services\Notification\NotificationDispatcher;
use App\Services\Storage\CloudflareR2Service;
use App\Services\Storage\TorrentStorageService;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalDownloads = (int) Application::sum('downloads');
        $formattedDownloads = $totalDownloads >= 1000000
            ? number_format($totalDownloads / 1000000, 1).'M'
            : ($totalDownloads >= 1000
                ? number_format($totalDownloads / 1000, 1).'K'
                : number_format($totalDownloads));

        $stats = [
            'total_apps' => Application::count(),
            'published_apps' => Application::where('published', true)->count(),
            'pending_apps' => Application::where('published', false)->count(),
            'featured_apps' => Application::where('featured', true)->count(),
            'total_downloads' => $totalDownloads,
            'formatted_downloads' => $formattedDownloads,
            'total_users' => User::count(),
            'total_categories' => Category::count(),
            'updates_this_week' => Application::where('updated_at', '>=', now()->subWeek())->count(),
            'total_reviews' => Review::count(),
            'pending_reviews' => Review::where('approved', false)->count(),
        ];

        $recentApps = Application::with('category')->latest('updated_at')->limit(6)->get();
        $topDownloaded = Application::with('category')->orderByDesc('downloads')->limit(5)->get();
        $categoriesStats = Category::withCount('applications')->orderByDesc('applications_count')->limit(6)->get();
        $recentReviews = Review::with('application')->latest()->limit(4)->get();
        $featuredApps = Application::with('category')->where('featured', true)->latest()->limit(4)->get();

        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'gemini_configured' => ! empty(setting('gemini_api_key')),
            'db_driver' => config('database.default'),
            'storage_symlink' => file_exists(public_path('storage')),
            'cache_driver' => config('cache.default'),
        ];

        $recentBrokenReports = Schema::hasTable('broken_link_reports')
            ? BrokenLinkReport::with('application')->latest()->limit(5)->get()
            : collect();
        $unresolvedReportsCount = Schema::hasTable('broken_link_reports')
            ? BrokenLinkReport::where('status', 'pending')->count()
            : 0;

        $topMissingSearches = Schema::hasTable('search_logs')
            ? SearchLog::where('results_count', 0)->selectRaw('query, count(*) as total')->groupBy('query')->orderByDesc('total')->limit(6)->get()
            : collect();

        $stats['broken_reports'] = $unresolvedReportsCount;

        return view('admin.dashboard', compact(
            'stats',
            'recentApps',
            'topDownloaded',
            'categoriesStats',
            'recentReviews',
            'featuredApps',
            'systemInfo',
            'recentBrokenReports',
            'unresolvedReportsCount',
            'topMissingSearches'
        ));
    }

    public function applications(Request $request)
    {
        $query = Application::with('category')->latest();

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'published') {
                $query->where('published', true);
            } elseif ($request->status === 'draft') {
                $query->where('published', false);
            } elseif ($request->status === 'featured') {
                $query->where('featured', true);
            }
        }

        $applications = $query->paginate(15)->withQueryString();
        $categories = Category::ordered()->get();
        $totalApps = Application::count();
        $publishedApps = Application::where('published', true)->count();
        $featuredApps = Application::where('featured', true)->count();

        return view('admin.applications.index', compact('applications', 'categories', 'totalApps', 'publishedApps', 'featuredApps'));
    }

    public function createApplication()
    {
        $categories = Category::active()->ordered()->get();
        $application = new Application;
        $app = $application;

        return view('admin.applications.form', compact('application', 'app', 'categories'));
    }

    public function storeApplication(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:applications,slug',
            'category_id' => 'required|exists:categories,id',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'features' => 'nullable|string',
            'version' => 'nullable|string|max:50',
            'size' => 'nullable|string|max:50',
            'developer' => 'nullable|string|max:255',
            'license' => 'nullable|string|max:100',
            'platform' => 'nullable|string|max:255',
            'download_url' => 'nullable|url|max:500',
            'download_url_external' => 'nullable|url|max:500',
            'download_mirrors' => 'nullable|array',
            'download_mirrors.*.name' => 'nullable|string|max:100',
            'download_mirrors.*.url' => 'nullable|string|max:1000',
            'has_torrent' => 'nullable|boolean',
            'torrent_url' => 'nullable|string|max:1000',
            'magnet_link' => 'nullable|string|max:2000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,svg,webp|max:4096',
            'screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
            'changelog' => 'nullable|string',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $validated['featured'] = $request->boolean('featured');
        $validated['popular'] = $request->boolean('popular');
        $validated['published'] = $request->boolean('published', true);
        $validated['has_torrent'] = $request->boolean('has_torrent') || ! empty($request->input('torrent_url')) || ! empty($request->input('magnet_link'));
        $validated['torrent_url'] = $request->input('torrent_url') ?: null;
        $validated['magnet_link'] = $request->input('magnet_link') ?: null;

        // Parse custom download mirrors
        $mirrors = [];
        if ($request->has('download_mirrors') && is_array($request->input('download_mirrors'))) {
            foreach ($request->input('download_mirrors') as $mirror) {
                $url = trim($mirror['url'] ?? '');
                $name = trim($mirror['name'] ?? '');
                if (! empty($url)) {
                    $mirrors[] = [
                        'name' => ! empty($name) ? $name : 'Servidor Alternativo',
                        'url' => $url,
                    ];
                }
            }
        }
        $validated['download_mirrors'] = ! empty($mirrors) ? $mirrors : null;

        if ($request->hasFile('icon')) {
            $validated['icon'] = $request->file('icon')->store('icons', 'public');
        }

        if ($request->hasFile('screenshot')) {
            $validated['screenshot'] = $request->file('screenshot')->store('screenshots', 'public');
        }

        $app = Application::create($validated);

        if (! empty($validated['version'])) {
            $app->versions()->create([
                'version' => $validated['version'],
                'changelog' => $request->input('changelog'),
                'download_url' => $validated['download_url'] ?? null,
                'download_mirrors' => $validated['download_mirrors'] ?? null,
                'size' => $validated['size'] ?? null,
                'is_current' => true,
                'released_at' => now(),
            ]);
        }

        if ($request->boolean('publish_to_telegram')) {
            try {
                app(TelegramBotService::class)->sendApplication($app);
            } catch (\Throwable $e) {
                Log::error('Error publishing to Telegram on store: '.$e->getMessage());
            }
        }

        return redirect()->route('admin.applications')->with('success', '¡Programa publicado exitosamente!');
    }

    public function editApplication(Application $application)
    {
        $categories = Category::active()->ordered()->get();
        $application->load(['category', 'currentVersion', 'versions']);
        $app = $application;

        return view('admin.applications.form', compact('application', 'app', 'categories'));
    }

    public function updateApplication(Request $request, Application $application)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:applications,slug,'.$application->id,
            'category_id' => 'required|exists:categories,id',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'features' => 'nullable|string',
            'version' => 'nullable|string|max:50',
            'size' => 'nullable|string|max:50',
            'developer' => 'nullable|string|max:255',
            'license' => 'nullable|string|max:100',
            'platform' => 'nullable|string|max:255',
            'download_url' => 'nullable|url|max:500',
            'download_url_external' => 'nullable|url|max:500',
            'download_mirrors' => 'nullable|array',
            'download_mirrors.*.name' => 'nullable|string|max:100',
            'download_mirrors.*.url' => 'nullable|string|max:1000',
            'has_torrent' => 'nullable|boolean',
            'torrent_url' => 'nullable|string|max:1000',
            'magnet_link' => 'nullable|string|max:2000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,svg,webp|max:4096',
            'screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
            'changelog' => 'nullable|string',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $validated['featured'] = $request->boolean('featured');
        $validated['popular'] = $request->boolean('popular');
        $validated['published'] = $request->boolean('published');
        $validated['has_torrent'] = $request->boolean('has_torrent') || ! empty($request->input('torrent_url')) || ! empty($request->input('magnet_link'));
        $validated['torrent_url'] = $request->input('torrent_url') ?: null;
        $validated['magnet_link'] = $request->input('magnet_link') ?: null;

        // Parse custom download mirrors
        $mirrors = [];
        if ($request->has('download_mirrors') && is_array($request->input('download_mirrors'))) {
            foreach ($request->input('download_mirrors') as $mirror) {
                $url = trim($mirror['url'] ?? '');
                $name = trim($mirror['name'] ?? '');
                if (! empty($url)) {
                    $mirrors[] = [
                        'name' => ! empty($name) ? $name : 'Servidor Alternativo',
                        'url' => $url,
                    ];
                }
            }
        }
        $validated['download_mirrors'] = ! empty($mirrors) ? $mirrors : null;

        if ($request->hasFile('icon')) {
            if ($application->icon) {
                Storage::disk('public')->delete($application->icon);
            }
            $validated['icon'] = $request->file('icon')->store('icons', 'public');
        }

        if ($request->hasFile('screenshot')) {
            if ($application->screenshot) {
                Storage::disk('public')->delete($application->screenshot);
            }
            $validated['screenshot'] = $request->file('screenshot')->store('screenshots', 'public');
        }

        $previousVersion = $application->version;
        $application->update($validated);

        if (! empty($validated['version'])) {
            $isNewVersion = ! empty($previousVersion) && $validated['version'] !== $previousVersion;

            if ($isNewVersion) {
                // Archive previous versions
                $application->versions()->update(['is_current' => false]);

                // Create new active version
                $application->versions()->create([
                    'version' => $validated['version'],
                    'changelog' => $request->input('changelog'),
                    'download_url' => $validated['download_url'] ?? null,
                    'download_mirrors' => $validated['download_mirrors'] ?? null,
                    'size' => $validated['size'] ?? null,
                    'is_current' => true,
                    'released_at' => now(),
                ]);
            } else {
                $currentVersion = $application->currentVersion;
                if ($currentVersion) {
                    $currentVersion->update([
                        'version' => $validated['version'],
                        'changelog' => $request->input('changelog', $currentVersion->changelog),
                        'download_url' => $validated['download_url'] ?? $currentVersion->download_url,
                        'download_mirrors' => $validated['download_mirrors'] ?? $currentVersion->download_mirrors,
                        'size' => $validated['size'] ?? $currentVersion->size,
                    ]);
                } else {
                    $application->versions()->create([
                        'version' => $validated['version'],
                        'changelog' => $request->input('changelog'),
                        'download_url' => $validated['download_url'] ?? null,
                        'download_mirrors' => $validated['download_mirrors'] ?? null,
                        'size' => $validated['size'] ?? null,
                        'is_current' => true,
                        'released_at' => now(),
                    ]);
                }
            }
        }

        if ($request->boolean('publish_to_telegram')) {
            try {
                app(TelegramBotService::class)->sendApplication($application);
            } catch (\Throwable $e) {
                Log::error('Error publishing to Telegram on update: '.$e->getMessage());
            }
        }

        return redirect()->route('admin.applications')->with('success', '¡Programa actualizado correctamente!');
    }

    public function destroyApplication(Application $application)
    {
        if ($application->icon) {
            Storage::disk('public')->delete($application->icon);
        }
        if ($application->screenshot) {
            Storage::disk('public')->delete($application->screenshot);
        }
        $application->delete();

        return redirect()->route('admin.applications')->with('success', 'Programa eliminado correctamente.');
    }

    public function toggleFeatured(Application $application): JsonResponse|RedirectResponse
    {
        $newFeatured = ! $application->featured;
        $application->update([
            'featured' => $newFeatured,
        ]);

        $featuredCount = Application::where('featured', true)->count();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'featured' => (bool) $application->featured,
                'featuredCount' => $featuredCount,
                'message' => $application->featured
                    ? "«{$application->name}» ahora está en Destacados (Featured)."
                    : "«{$application->name}» se quitó de Destacados (Featured).",
            ]);
        }

        return back()->with('success', $application->featured
            ? "«{$application->name}» se agregó a Destacados (Featured)."
            : "«{$application->name}» se quitó de Destacados (Featured).");
    }

    /**
     * Publish a single application directly to Telegram channel
     */
    public function publishToTelegram(Application $application, TelegramBotService $telegramService): JsonResponse
    {
        $result = $telegramService->sendApplication($application);
        $fresh = $application->fresh();

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? ($result['success'] ? "«{$application->name}» se publicó en Telegram exitosamente." : 'No se pudo publicar en Telegram.'),
            'telegram_sent' => (bool) $fresh->telegram_sent,
            'telegram_sent_at' => $fresh->telegram_sent_at?->format('d/m/Y H:i'),
        ]);
    }

    public function resetDownloads(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'zero');

        if ($mode === 'real') {
            $apps = Application::all();
            foreach ($apps as $app) {
                $realCount = $app->downloads()->count();
                $app->update(['downloads' => $realCount]);
            }
            $message = 'Contadores de descargas sincronizados con las descargas reales del portal.';
        } else {
            Application::query()->update(['downloads' => 0]);
            $message = 'Todos los contadores de descargas han sido reiniciados a 0 exitosamente.';
        }

        Cache::forget('home_stats');

        return back()->with('success', $message);
    }

    public function categories(Request $request)
    {
        $query = Category::withCount('applications')->ordered();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('slug', 'like', "%{$s}%");
            });
        }

        $categories = $query->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function createCategory()
    {
        return view('admin.categories.form');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        Category::create($validated);

        return redirect()->route('admin.categories')->with('success', 'Category created successfully.');
    }

    public function editCategory(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug,'.$category->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        $category->update($validated);

        return redirect()->route('admin.categories')->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(Category $category)
    {
        if ($category->applications()->count() > 0) {
            return redirect()->route('admin.categories')->with('error', 'Cannot delete category with applications.');
        }
        $category->delete();

        return redirect()->route('admin.categories')->with('success', 'Category deleted successfully.');
    }

    public function settings(TelegramBotService $telegramService)
    {
        $settings = Setting::getAll();
        $telegramStats = $telegramService->getQueueStats();

        return view('admin.settings.index', compact('settings', 'telegramStats'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'logo_type' => 'nullable|in:text_icon,image',
            'site_name' => 'nullable|string|max:100',
            'site_name_highlight' => 'nullable|string|max:100',
            'logo_icon' => 'nullable|string|max:50',
            'logo_size' => 'nullable|integer|min:14|max:48',
            'logo_image' => 'nullable|image|max:2048',
            'favicon_image' => 'nullable|file|extensions:ico,png,svg,webp|max:2048',
            'seo_meta_title' => 'nullable|string|max:255',
            'seo_meta_description' => 'nullable|string|max:500',
            'seo_app_title_template' => 'nullable|string|max:255',
            'seo_app_desc_template' => 'nullable|string|max:500',
            'seo_keywords' => 'nullable|string|max:500',
            'seo_og_image' => 'nullable|image|max:3072',
            'site_tagline' => 'nullable|string|max:255',
            'site_description' => 'nullable|string|max:1000',
            'footer_text' => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:255',
            'telegram_channel' => 'nullable|string|max:255',
            'twitter_url' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|string|max:255',
            'instagram_url' => 'nullable|string|max:255',
            'discord_url' => 'nullable|string|max:255',
            'ai_provider' => 'nullable|string|in:deepseek,gemini',
            'deepseek_api_key' => 'nullable|string|max:500',
            'deepseek_model' => 'nullable|string|max:100',
            'deepseek_base_url' => 'nullable|string|max:500',
            'gemini_api_key' => 'nullable|string|max:255',
            'gemini_model' => 'nullable|string|in:gemini-2.5-flash,gemini-2.5-pro,gemini-2.0-flash',
            'gemini_auto_generate' => 'nullable|string|in:0,1',
            'gemini_target_words' => 'nullable|integer|min:30|max:1000',
            'gemini_features_count' => 'nullable|integer|min:3|max:15',
            'r2_account_id' => 'nullable|string|max:255',
            'r2_access_key_id' => 'nullable|string|max:255',
            'r2_secret_access_key' => 'nullable|string|max:255',
            'r2_bucket' => 'nullable|string|max:255',
            'r2_url' => 'nullable|string|max:255',
            'torrentmac_storage_disk' => 'nullable|string|in:local,r2',
            'custom_head_code' => 'nullable|string',
            'custom_body_code' => 'nullable|string',
            'custom_footer_code' => 'nullable|string',
            'vip_download_enabled' => 'nullable|boolean',
            'vip_download_url' => 'nullable|string|max:1000',
            'vip_download_text' => 'nullable|string|max:100',
            'vip_download_subtext' => 'nullable|string|max:150',
            'vip_download_badge' => 'nullable|string|max:50',
            'vip_download_open_new_tab' => 'nullable|boolean',
            'topbar_enabled' => 'nullable|boolean',
            'topbar_text' => 'nullable|string|max:500',
            'topbar_badge' => 'nullable|string|max:50',
            'topbar_button_text' => 'nullable|string|max:100',
            'topbar_button_url' => 'nullable|string|max:1000',
            'topbar_style' => 'nullable|string|in:vip,sky,emerald,dark',
            'topbar_closable' => 'nullable|boolean',
            'topbar_open_new_tab' => 'nullable|boolean',
        ]);

        // Text & Branding settings
        if ($request->has('logo_type')) {
            Setting::set('logo_type', $validated['logo_type'] ?? 'text_icon', 'branding');
        }
        if ($request->has('site_name')) {
            Setting::set('site_name', $validated['site_name'] ?? 'HackMac', 'branding');
        }
        if ($request->has('site_name_highlight')) {
            Setting::set('site_name_highlight', $validated['site_name_highlight'] ?? '.cc', 'branding');
        }
        if ($request->has('logo_icon')) {
            Setting::set('logo_icon', $validated['logo_icon'] ?? 'finder', 'branding');
        }
        if ($request->has('logo_size')) {
            Setting::set('logo_size', (int) ($validated['logo_size'] ?? 24), 'branding');
        }

        // Logo Image upload / removal
        if ($request->hasFile('logo_image')) {
            $path = $request->file('logo_image')->store('branding', 'public');
            Setting::set('logo_image', Storage::url($path), 'branding');
        } elseif ($request->boolean('remove_logo_image')) {
            Setting::set('logo_image', null, 'branding');
        }

        // Favicon upload / removal
        if ($request->hasFile('favicon_image')) {
            $path = $request->file('favicon_image')->store('branding', 'public');
            Setting::set('favicon_image', Storage::url($path), 'branding');
        } elseif ($request->boolean('remove_favicon_image')) {
            Setting::set('favicon_image', null, 'branding');
        }

        // SEO OpenGraph upload / removal
        if ($request->hasFile('seo_og_image')) {
            $path = $request->file('seo_og_image')->store('branding', 'public');
            Setting::set('seo_og_image', Storage::url($path), 'seo');
        } elseif ($request->boolean('remove_seo_og_image')) {
            Setting::set('seo_og_image', null, 'seo');
        }

        // SEO Fields
        if ($request->has('seo_meta_title')) {
            Setting::set('seo_meta_title', $validated['seo_meta_title'] ?? null, 'seo');
        }
        if ($request->has('seo_meta_description')) {
            Setting::set('seo_meta_description', $validated['seo_meta_description'] ?? null, 'seo');
        }
        if ($request->has('seo_app_title_template')) {
            Setting::set('seo_app_title_template', $validated['seo_app_title_template'] ?? null, 'seo');
        }
        if ($request->has('seo_app_desc_template')) {
            Setting::set('seo_app_desc_template', $validated['seo_app_desc_template'] ?? null, 'seo');
        }
        if ($request->has('seo_keywords')) {
            Setting::set('seo_keywords', $validated['seo_keywords'] ?? null, 'seo');
        }

        // General Info & Descriptions
        if ($request->has('site_tagline')) {
            Setting::set('site_tagline', $validated['site_tagline'] ?? null, 'general');
        }
        if ($request->has('site_description')) {
            Setting::set('site_description', $validated['site_description'] ?? null, 'general');
        }
        if ($request->has('footer_text')) {
            Setting::set('footer_text', $validated['footer_text'] ?? null, 'general');
        }
        if ($request->has('contact_email')) {
            Setting::set('contact_email', $validated['contact_email'] ?? null, 'general');
        }
        if ($request->has('telegram_channel')) {
            Setting::set('telegram_channel', $validated['telegram_channel'] ?? null, 'general');
        }
        if ($request->has('twitter_url')) {
            Setting::set('twitter_url', $validated['twitter_url'] ?? null, 'general');
        }
        if ($request->has('facebook_url')) {
            Setting::set('facebook_url', $validated['facebook_url'] ?? null, 'general');
        }
        if ($request->has('instagram_url')) {
            Setting::set('instagram_url', $validated['instagram_url'] ?? null, 'general');
        }
        if ($request->has('discord_url')) {
            Setting::set('discord_url', $validated['discord_url'] ?? null, 'general');
        }

        // AI Settings (DeepSeek & Gemini)
        if ($request->has('ai_provider')) {
            Setting::set('ai_provider', $validated['ai_provider'] ?? 'gemini', 'ai');
        }
        if ($request->has('deepseek_api_key')) {
            Setting::set('deepseek_api_key', $validated['deepseek_api_key'] ?? '', 'ai');
        }
        if ($request->has('deepseek_model')) {
            Setting::set('deepseek_model', $validated['deepseek_model'] ?? 'deepseek-flash', 'ai');
        }
        if ($request->has('deepseek_base_url')) {
            Setting::set('deepseek_base_url', $validated['deepseek_base_url'] ?? '', 'ai');
        }
        if ($request->has('gemini_api_key')) {
            Setting::set('gemini_api_key', $validated['gemini_api_key'] ?? '', 'ai');
        }
        if ($request->has('gemini_model')) {
            Setting::set('gemini_model', $validated['gemini_model'] ?? 'gemini-2.5-flash', 'ai');
        }
        if ($request->has('gemini_auto_generate')) {
            Setting::set('gemini_auto_generate', $validated['gemini_auto_generate'] ?? '1', 'ai');
        }
        if ($request->has('gemini_target_words')) {
            Setting::set('gemini_target_words', (string) ($validated['gemini_target_words'] ?? 60), 'ai');
        }
        if ($request->has('gemini_features_count')) {
            Setting::set('gemini_features_count', (string) ($validated['gemini_features_count'] ?? 7), 'ai');
        }

        // Cloudflare R2 & Storage Settings
        if ($request->has('r2_account_id')) {
            Setting::set('r2_account_id', trim((string) ($validated['r2_account_id'] ?? '')), 'storage');
        }
        if ($request->has('r2_access_key_id')) {
            Setting::set('r2_access_key_id', trim((string) ($validated['r2_access_key_id'] ?? '')), 'storage');
        }
        if ($request->has('r2_secret_access_key')) {
            Setting::set('r2_secret_access_key', trim((string) ($validated['r2_secret_access_key'] ?? '')), 'storage');
        }
        if ($request->has('r2_bucket')) {
            Setting::set('r2_bucket', trim((string) ($validated['r2_bucket'] ?? '')), 'storage');
        }
        if ($request->has('r2_url')) {
            Setting::set('r2_url', trim((string) ($validated['r2_url'] ?? '')), 'storage');
        }
        if ($request->has('torrentmac_storage_disk')) {
            Setting::set('torrentmac_storage_disk', $validated['torrentmac_storage_disk'] ?? 'local', 'storage');
        }

        // Scripts & Analytics Code Injection
        if ($request->has('custom_head_code')) {
            Setting::set('custom_head_code', $request->input('custom_head_code'), 'scripts');
        }
        if ($request->has('custom_body_code')) {
            Setting::set('custom_body_code', $request->input('custom_body_code'), 'scripts');
        }
        if ($request->has('custom_footer_code')) {
            Setting::set('custom_footer_code', $request->input('custom_footer_code'), 'scripts');
        }

        // Automation & Real-Time Notifications (Telegram & Discord)
        if ($request->has('notifications_settings') || $request->input('active_tab') === 'notifications') {
            Setting::set('telegram_enabled', $request->boolean('telegram_enabled') ? '1' : '0', 'notifications');
            Setting::set('telegram_bot_token', trim((string) $request->input('telegram_bot_token', '')), 'notifications');
            Setting::set('telegram_channel_id', trim((string) $request->input('telegram_channel_id', '')), 'notifications');
            Setting::set('telegram_channel_url', trim((string) $request->input('telegram_channel_url', 'https://t.me/hackmac')), 'notifications');
            Setting::set('telegram_button_tooltip', trim((string) $request->input('telegram_button_tooltip', '¿Problemas con la descarga o buscas otra app? Únete a nuestro Telegram')), 'notifications');
            Setting::set('telegram_auto_pilot', $request->boolean('telegram_auto_pilot') ? '1' : '0', 'notifications');
            Setting::set('telegram_daily_limit', (string) max(0, (int) $request->input('telegram_daily_limit', 20)), 'notifications');
            Setting::set('telegram_floating_button_enabled', $request->boolean('telegram_floating_button_enabled') ? '1' : '0', 'notifications');
            if ($request->has('telegram_template')) {
                Setting::set('telegram_template', trim((string) $request->input('telegram_template', '')), 'notifications');
            }
            Setting::set('telegram_post_button_text', trim((string) $request->input('telegram_post_button_text', '📥 DESCARGAR AHORA')), 'notifications');
            Setting::set('discord_enabled', $request->boolean('discord_enabled') ? '1' : '0', 'notifications');
            Setting::set('discord_webhook_url', trim((string) $request->input('discord_webhook_url', '')), 'notifications');
            Setting::set('notify_on_new_app', $request->boolean('notify_on_new_app') ? '1' : '0', 'notifications');
            Setting::set('notify_on_update', $request->boolean('notify_on_update') ? '1' : '0', 'notifications');
            Setting::set('notify_on_broken_link', $request->boolean('notify_on_broken_link') ? '1' : '0', 'notifications');
        }

        // VIP Download Button & Top Bar Settings
        if ($request->has('vip_download_settings') || $request->input('active_tab') === 'vip') {
            Setting::set('vip_download_enabled', $request->boolean('vip_download_enabled') ? '1' : '0', 'vip');
            Setting::set('vip_download_url', trim((string) $request->input('vip_download_url', '')), 'vip');
            Setting::set('vip_download_text', trim((string) $request->input('vip_download_text', 'Download Speed VIP')), 'vip');
            Setting::set('vip_download_subtext', trim((string) $request->input('vip_download_subtext', 'Direct High-Speed Server • Max Priority • 0s Wait')), 'vip');
            Setting::set('vip_download_badge', trim((string) $request->input('vip_download_badge', 'ULTRA FAST')), 'vip');
            Setting::set('vip_download_open_new_tab', $request->boolean('vip_download_open_new_tab') ? '1' : '0', 'vip');

            // Top Bar
            Setting::set('topbar_enabled', $request->boolean('topbar_enabled') ? '1' : '0', 'vip');
            Setting::set('topbar_text', trim((string) $request->input('topbar_text', '')), 'vip');
            Setting::set('topbar_badge', trim((string) $request->input('topbar_badge', 'AVISO')), 'vip');
            Setting::set('topbar_button_text', trim((string) $request->input('topbar_button_text', '')), 'vip');
            Setting::set('topbar_button_url', trim((string) $request->input('topbar_button_url', '')), 'vip');
            Setting::set('topbar_style', (string) $request->input('topbar_style', 'vip'), 'vip');
            Setting::set('topbar_closable', $request->boolean('topbar_closable') ? '1' : '0', 'vip');
            Setting::set('topbar_open_new_tab', $request->boolean('topbar_open_new_tab') ? '1' : '0', 'vip');
        }

        Setting::clearCache();

        $redirectUrl = $request->filled('active_tab')
            ? route('admin.settings', ['tab' => $request->input('active_tab')])
            : route('admin.settings');

        return redirect($redirectUrl)->with('success', 'Configuración guardada exitosamente.');
    }

    /**
     * Test DeepSeek API connection
     */
    public function testDeepSeek(Request $request, DeepSeekService $deepSeekService): JsonResponse
    {
        $apiKey = $request->input('api_key');
        $model = $request->input('model');
        $baseUrl = $request->input('base_url');

        $result = $deepSeekService->testConnection($apiKey, $model, $baseUrl);

        return response()->json($result);
    }

    /**
     * Test Google Gemini API connection
     */
    public function testGemini(Request $request, GeminiService $geminiService): JsonResponse
    {
        $apiKey = $request->input('api_key');
        $model = $request->input('model');

        $result = $geminiService->testConnection($apiKey, $model);

        return response()->json($result);
    }

    /**
     * Test Cloudflare R2 Storage connection
     */
    public function testR2(Request $request, CloudflareR2Service $r2Service): JsonResponse
    {
        $accountId = $request->input('account_id');
        $accessKey = $request->input('access_key_id');
        $secretKey = $request->input('secret_access_key');
        $bucket = $request->input('bucket');

        $result = $r2Service->testConnection($accountId, $accessKey, $secretKey, $bucket);

        return response()->json($result);
    }

    /**
     * Get real-time stats for Cloudflare R2 and Torrent storage
     */
    public function r2Stats(CloudflareR2Service $r2Service): JsonResponse
    {
        $isConfigured = $r2Service->isConfigured();
        $r2Enabled = (bool) Setting::get('r2_enabled', Setting::get('torrentmac_storage_disk') === 'r2');
        $currentDisk = Setting::get('torrentmac_storage_disk', 'local');

        $totalTorrents = Application::where('has_torrent', true)->count();

        // Stored on Cloudflare R2 (URL contains r2.cloudflarestorage.com or custom domain)
        $inR2 = Application::where('has_torrent', true)
            ->where(function ($q) {
                $q->where('torrent_url', 'like', '%r2.cloudflarestorage.com%')
                    ->orWhere('torrent_url', 'like', '%r2.dev%');
            })->count();

        // Stored locally on public disk
        $inLocal = Application::where('has_torrent', true)
            ->whereNotNull('torrent_file_path')
            ->where('torrent_url', 'not like', '%r2%')
            ->count();

        // Still external (e.g. torrentmac) or missing localized file
        $pendingExternal = Application::where('has_torrent', true)
            ->where(function ($q) {
                $q->whereNull('torrent_file_path')
                    ->orWhere('torrent_url', 'like', '%torrentmac%')
                    ->orWhere('torrent_file_path', 'not like', '%HackMac.cc%');
            })->count();

        // Fallback magnet available
        $fallbackMagnet = Application::where('has_torrent', true)
            ->whereNotNull('magnet_link')
            ->where(function ($q) {
                $q->whereNull('torrent_file_path')
                    ->orWhere('torrent_url', 'like', '%torrentmac%');
            })->count();

        return response()->json([
            'success' => true,
            'is_configured' => $isConfigured,
            'r2_enabled' => $r2Enabled,
            'current_disk' => $currentDisk,
            'total_torrents' => $totalTorrents,
            'in_r2' => $inR2,
            'in_local' => $inLocal,
            'pending_external' => $pendingExternal,
            'fallback_magnet' => $fallbackMagnet,
        ]);
    }

    /**
     * Toggle Cloudflare R2 master switch ON / OFF
     */
    public function toggleR2(Request $request): JsonResponse
    {
        $enabled = $request->boolean('enabled');

        Setting::set('r2_enabled', $enabled ? '1' : '0', 'storage');
        Setting::set('torrentmac_storage_disk', $enabled ? 'r2' : 'local', 'storage');
        Setting::clearCache();

        return response()->json([
            'success' => true,
            'r2_enabled' => $enabled,
            'current_disk' => $enabled ? 'r2' : 'local',
            'message' => $enabled
                ? 'Cloudflare R2 ha sido ACTIVADO como destino principal de almacenamiento.'
                : 'Cloudflare R2 ha sido DESACTIVADO. El sistema usará almacenamiento local.',
        ]);
    }

    /**
     * Migrate a batch of torrents to Cloudflare R2
     */
    public function migrateR2Batch(Request $request, TorrentStorageService $storageService, CloudflareR2Service $r2Service): JsonResponse
    {
        if (! $r2Service->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Cloudflare R2 no está configurado. Por favor completa y prueba tus credenciales antes de migrar.',
            ], 422);
        }

        // Ensure R2 is active during migration
        Setting::set('torrentmac_storage_disk', 'r2', 'storage');

        $mode = $request->input('mode', 'pending_only');
        $limit = min(25, max(1, (int) $request->input('limit', 10)));

        $query = Application::query()->where('has_torrent', true);

        if ($mode === 'pending_only') {
            $query->where(function ($q) {
                $q->whereNull('torrent_file_path')
                    ->orWhere('torrent_url', 'like', '%torrentmac%')
                    ->orWhere('torrent_file_path', 'not like', '%HackMac.cc%');
            });
        } elseif ($mode === 'all') {
            // All torrents not yet in R2
            $query->where(function ($q) {
                $q->where('torrent_url', 'not like', '%r2.cloudflarestorage.com%')
                    ->where('torrent_url', 'not like', '%r2.dev%');
            });
        }

        $totalRemaining = (clone $query)->count();
        $apps = $query->orderBy('id', 'desc')->limit($limit)->get();

        $processed = [];

        foreach ($apps as $app) {
            $result = $storageService->localizeApplicationTorrent($app, null, false);

            $processed[] = [
                'id' => $app->id,
                'name' => $app->name,
                'version' => $app->version,
                'success' => $result['success'] ?? false,
                'filename' => $result['filename'] ?? basename($app->torrent_file_path ?? ''),
                'driver' => $result['storage_driver'] ?? 'local',
                'fallback_magnet' => ! empty($result['fallback_magnet']),
                'error' => $result['error'] ?? null,
            ];
        }

        $remainingAfter = max(0, $totalRemaining - count($processed));

        return response()->json([
            'success' => true,
            'processed' => $processed,
            'count' => count($processed),
            'remaining' => $remainingAfter,
            'done' => $remainingAfter === 0,
        ]);
    }

    /**
     * Regenerate Application description and 7 features using active AI (DeepSeek or Gemini)
     */
    public function generateAiContent(Application $application, ContentGeneratorService $aiGenerator): JsonResponse
    {
        $content = $aiGenerator->generateAppContent(
            name: $application->name,
            category: $application->category?->name ?? 'Utilities',
            version: $application->version ?? '1.0',
            shortDesc: $application->short_description ?? '',
            scrapedDesc: $application->description ?? '',
            categorySlug: $application->category?->slug ?? ''
        );

        if (! $content) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo generar el contenido con el motor de IA activo. Verifica tus credenciales (DeepSeek o Gemini) en Configuración.',
            ], 422);
        }

        $application->update([
            'description' => $content['description'],
            'features' => $content['features'],
        ]);

        return response()->json([
            'success' => true,
            'message' => '¡Contenido generado exitosamente con '.($aiGenerator->getActiveProvider() === 'deepseek' ? 'DeepSeek' : 'Gemini').'!',
            'description' => $content['description'],
            'features' => $content['features'],
        ]);
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:publish,unpublish,feature,unfeature,delete',
            'selected_ids' => 'required|array',
            'selected_ids.*' => 'exists:applications,id',
        ]);

        $ids = $validated['selected_ids'];
        $count = count($ids);

        match ($validated['action']) {
            'publish' => Application::whereIn('id', $ids)->update(['published' => true]),
            'unpublish' => Application::whereIn('id', $ids)->update(['published' => false]),
            'feature' => Application::whereIn('id', $ids)->update(['featured' => true]),
            'unfeature' => Application::whereIn('id', $ids)->update(['featured' => false]),
            'delete' => Application::whereIn('id', $ids)->delete(),
        };

        cache()->forget('home_stats');
        cache()->forget('home_featured_apps');

        return back()->with('success', "Acción ejecutada correctamente en {$count} aplicaciones.");
    }

    public function reports(Request $request): View
    {
        $status = $request->input('status', 'all');

        if (! Schema::hasTable('broken_link_reports')) {
            $reports = new LengthAwarePaginator([], 0, 20);

            return view('admin.reports.index', [
                'reports' => $reports,
                'status' => $status,
                'totalPending' => 0,
                'totalResolved' => 0,
                'totalReports' => 0,
            ]);
        }

        $query = BrokenLinkReport::with('application')->latest();

        if ($status === 'pending') {
            $query->where('status', 'pending');
        } elseif ($status === 'resolved') {
            $query->where('status', 'resolved');
        }

        $reports = $query->paginate(20)->withQueryString();
        $totalPending = BrokenLinkReport::where('status', 'pending')->count();
        $totalResolved = BrokenLinkReport::where('status', 'resolved')->count();
        $totalReports = BrokenLinkReport::count();

        return view('admin.reports.index', compact(
            'reports',
            'status',
            'totalPending',
            'totalResolved',
            'totalReports'
        ));
    }

    public function resolveReport(Request $request, int $reportId): RedirectResponse
    {
        if (Schema::hasTable('broken_link_reports')) {
            BrokenLinkReport::where('id', $reportId)->update(['status' => 'resolved']);
        }

        return back()->with('success', 'Reporte marcado como solucionado.');
    }

    public function destroyReport(int $reportId): RedirectResponse
    {
        if (Schema::hasTable('broken_link_reports')) {
            BrokenLinkReport::where('id', $reportId)->delete();
        }

        return back()->with('success', 'Reporte eliminado.');
    }

    /**
     * Search live link candidates from Haxmac and Torrentmac for a reported broken application
     */
    public function searchReportReplacement(int $reportId, AutoLinkHealerService $healer): JsonResponse
    {
        $report = BrokenLinkReport::with('application')->findOrFail($reportId);

        if (! $report->application) {
            return response()->json([
                'success' => false,
                'message' => 'La aplicación asociada a este reporte ya no existe en el catálogo.',
                'candidates' => [],
            ], 404);
        }

        $candidates = $healer->searchCandidates($report->application->name, $report->application->version);

        return response()->json([
            'success' => true,
            'application' => [
                'id' => $report->application->id,
                'name' => $report->application->name,
                'version' => $report->application->version,
                'current_download_url' => $report->application->download_url,
                'current_magnet' => $report->application->magnet_link,
            ],
            'candidates' => $candidates,
        ]);
    }

    /**
     * Auto-repair a reported application using the best scraped candidate
     */
    public function autoRepairReport(int $reportId, AutoLinkHealerService $healer): JsonResponse
    {
        $report = BrokenLinkReport::with('application')->findOrFail($reportId);

        if (! $report->application) {
            return response()->json([
                'success' => false,
                'message' => 'La aplicación asociada a este reporte ya no existe.',
            ], 404);
        }

        $result = $healer->healApplication($report->application, $report);

        return response()->json($result);
    }

    /**
     * Apply selected candidate or manual link input to the reported application
     */
    public function applyReportReplacement(Request $request, int $reportId, AutoLinkHealerService $healer): JsonResponse
    {
        $report = BrokenLinkReport::with('application')->findOrFail($reportId);

        if (! $report->application) {
            return response()->json([
                'success' => false,
                'message' => 'La aplicación asociada a este reporte ya no existe.',
            ], 404);
        }

        // If candidate object is provided
        if ($request->has('candidate') && is_array($request->input('candidate'))) {
            $candidate = $request->input('candidate');
            $healer->applyCandidate($report->application, $candidate, $report);

            return response()->json([
                'success' => true,
                'message' => '¡Enlace de reemplazo aplicado con éxito desde '.($candidate['source'] ?? 'scraper').'!',
            ]);
        }

        // Manual replacement
        $downloadUrl = trim($request->input('download_url', ''));
        $magnetLink = trim($request->input('magnet_link', ''));
        $version = trim($request->input('version', ''));

        if (empty($downloadUrl) && empty($magnetLink)) {
            return response()->json([
                'success' => false,
                'message' => 'Debes proporcionar al menos una URL de descarga o un enlace Magnet.',
            ], 422);
        }

        $updates = [];
        if (! empty($downloadUrl)) {
            $updates['download_url'] = $downloadUrl;
        }
        if (! empty($magnetLink)) {
            $updates['magnet_link'] = $magnetLink;
            $updates['has_torrent'] = true;
        }
        if (! empty($version)) {
            $updates['version'] = $version;
        }

        $report->application->update($updates);

        $report->update([
            'status' => 'resolved',
            'notes' => trim(($report->notes ? $report->notes."\n" : '').'✓ Enlace reparado manualmente el '.now()->format('d/m/Y H:i')),
        ]);

        return response()->json([
            'success' => true,
            'message' => '¡Enlace actualizado y reporte marcado como solucionado!',
        ]);
    }

    /**
     * Diagnose health of an application associated with a report
     */
    public function checkReportHealth(int $reportId, LinkHealthCheckerService $checker): JsonResponse
    {
        $report = BrokenLinkReport::with('application')->findOrFail($reportId);

        if (! $report->application) {
            return response()->json([
                'success' => false,
                'message' => 'La aplicación ya no existe.',
            ], 404);
        }

        $health = $checker->checkApplication($report->application);

        return response()->json([
            'success' => true,
            'health' => $health,
        ]);
    }

    /**
     * Live Scanner: check a batch of published applications for broken links
     */
    public function scanBatchHealth(Request $request, LinkHealthCheckerService $checker): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(15, max(3, (int) $request->input('per_page', 6)));

        $query = Application::published()->with('category')->latest();

        $totalApps = $query->count();
        $apps = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        $results = [];
        $deadFound = 0;

        foreach ($apps as $app) {
            $health = $checker->checkApplication($app);
            $isBroken = ! $health['has_working_link'] && $health['checked_count'] > 0;
            if ($isBroken) {
                $deadFound++;
            }

            $results[] = [
                'id' => $app->id,
                'name' => $app->name,
                'version' => $app->version ?? 'N/A',
                'category' => $app->category?->name ?? 'General',
                'icon_url' => $app->icon_url,
                'edit_url' => route('admin.applications.edit', $app),
                'live_url' => route('app', $app->slug),
                'is_broken' => $isBroken,
                'checked_count' => $health['checked_count'],
                'dead_count' => $health['dead_count'],
                'links' => $health['results'],
            ];
        }

        $processedSoFar = min($totalApps, $page * $perPage);
        $hasMore = $processedSoFar < $totalApps;

        return response()->json([
            'success' => true,
            'page' => $page,
            'per_page' => $perPage,
            'total_apps' => $totalApps,
            'processed_count' => $processedSoFar,
            'has_more' => $hasMore,
            'dead_in_batch' => $deadFound,
            'apps' => $results,
        ]);
    }

    /**
     * Auto-repair an application directly from the Live Scanner monitor
     */
    public function autoRepairApp(Application $application, AutoLinkHealerService $healer): JsonResponse
    {
        $result = $healer->healApplication($application);

        return response()->json($result);
    }

    /**
     * Test Telegram notification channel
     */
    public function testTelegram(Request $request, TelegramBotService $telegramService): JsonResponse
    {
        $botToken = $request->input('bot_token');
        $chatId = $request->input('channel_id');

        $result = $telegramService->testConnection($botToken, $chatId);

        return response()->json($result);
    }

    /**
     * Dispatch 1 pending application now to Telegram
     */
    public function dispatchTelegramOne(TelegramBotService $telegramService): JsonResponse
    {
        $result = $telegramService->dispatchNext();
        $stats = $telegramService->getQueueStats();

        return response()->json(array_merge($result, ['stats' => $stats]));
    }

    /**
     * Instant toggle of Telegram Auto-Pilot
     */
    public function toggleTelegramAutoPilot(Request $request, TelegramBotService $telegramService): JsonResponse
    {
        $current = filter_var(Setting::get('telegram_auto_pilot', false), FILTER_VALIDATE_BOOLEAN);
        $new = $request->has('auto_pilot') ? $request->boolean('auto_pilot') : ! $current;

        Setting::set('telegram_auto_pilot', $new ? '1' : '0', 'notifications');
        Setting::clearCache();

        return response()->json([
            'success' => true,
            'auto_pilot' => $new,
            'stats' => $telegramService->getQueueStats(),
            'message' => $new ? '✓ Piloto Automático de Telegram activado.' : 'Piloto Automático de Telegram pausado.',
        ]);
    }

    /**
     * Get live Telegram queue statistics
     */
    public function telegramStats(TelegramBotService $telegramService): JsonResponse
    {
        return response()->json($telegramService->getQueueStats());
    }

    /**
     * Test Discord Webhook notification channel
     */
    public function testDiscord(Request $request, NotificationDispatcher $dispatcher): JsonResponse
    {
        $webhookUrl = $request->input('webhook_url');

        $result = $dispatcher->testDiscord($webhookUrl);

        return response()->json($result);
    }
}
