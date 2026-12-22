<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\SocialIntegration;
use App\Models\SocialPublication;
use App\Models\Video;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Tableau de bord Web-X : contenus, rendez-vous, diffusions et état des intégrations. */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $count = fn (string $model, ContentStatus $status, ?string $type = null) => $model::query()->where('status', $status->value)->when($type, fn ($q) => $q->where('type', $type))->count();

        $latest = collect()
            ->merge(Post::query()->latest('updated_at')->limit(6)->get())
            ->merge(Page::query()->latest('updated_at')->limit(4)->get())
            ->merge(Service::query()->latest('updated_at')->limit(4)->get())
            ->merge(Video::query()->latest('updated_at')->limit(4)->get())
            ->sortByDesc('updated_at')->take(8)->values();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Pages', 'value' => $count(Page::class, ContentStatus::Published), 'hint' => $count(Page::class, ContentStatus::Draft).' brouillon(s)', 'icon' => 'file-text', 'url' => route('admin.pages.index')],
                ['label' => 'Actualités', 'value' => $count(Post::class, ContentStatus::Published, 'news'), 'hint' => $count(Post::class, ContentStatus::Scheduled, 'news').' programmée(s)', 'icon' => 'newspaper', 'url' => route('admin.posts.index')],
                ['label' => 'Événements', 'value' => $count(Post::class, ContentStatus::Published, 'event'), 'hint' => Post::query()->published()->upcoming()->count().' à venir · '.$count(Post::class, ContentStatus::Scheduled, 'event').' programmé(s)', 'icon' => 'calendar-days', 'url' => route('admin.posts.index', ['type' => 'event'])],
                Gate::allows('appointments.manage')
                    ? ['label' => 'Rendez-vous à traiter', 'value' => Appointment::query()->open()->count(), 'hint' => Appointment::query()->where('status', 'confirmed')->whereDate('scheduled_date', '>=', today())->count().' confirmé(s) à venir', 'icon' => 'calendar-check', 'url' => route('admin.appointments.index')]
                    : ['label' => 'Vidéos en ligne', 'value' => Video::query()->visible()->count(), 'icon' => 'monitor-play', 'url' => route('admin.videos.index')],
            ],
            'latest' => $latest,
            'drafts' => $this->drafts(),
            'integrations' => Gate::allows('social.publish') ? SocialIntegration::query()->orderBy('platform')->get() : collect(),
            'publications' => Gate::allows('social.publish') ? SocialPublication::query()->with('post')->latest('updated_at')->limit(6)->get() : collect(),
            'failedPublications' => Gate::allows('social.publish') ? SocialPublication::query()->where('status', 'failed')->count() : 0,
            'appointments' => Gate::allows('appointments.manage') ? Appointment::query()->open()->orderBy('preferred_date')->limit(5)->get() : collect(),
            'unreadMessages' => Gate::allows('messages.manage') ? ContactMessage::query()->unread()->count() : null,
            'messages' => Gate::allows('messages.manage') ? ContactMessage::query()->with('site')->latest()->limit(4)->get() : collect(),
            'activity' => Gate::allows('audit.view') ? AuditLog::query()->with('user')->latest('created_at')->limit(6)->get() : collect(),
            'user' => $user,
        ]);
    }

    private function drafts(): Collection
    {
        return collect([Post::class, Page::class, Service::class, Video::class])
            ->flatMap(fn ($m) => $m::query()->where('status', 'draft')->latest('updated_at')->limit(5)->get())
            ->sortByDesc('updated_at')->take(6)->values();
    }
}
