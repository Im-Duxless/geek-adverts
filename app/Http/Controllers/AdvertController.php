<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Http\Requests\AdvertFilterRequest;
use App\Http\Requests\AttachServiceRequest;
use App\Http\Requests\StatusRequest;
use App\Models\Advert;
use App\Models\Category;
use App\Models\DeclineReason;
use App\Services\AdvertExport;
use App\Services\AdvertSearch;
use App\Services\ModerationService;
use Illuminate\Http\Request;

class AdvertController
{
    public function index(AdvertFilterRequest $request, AdvertSearch $search)
    {
        $filters = $request->validated();
        $at = now();
        $query = $search->query($filters, $at)->with([
            'author', 'firstPhoto', 'services' => fn ($services) => $services->active($at),
        ]);
        $adverts = $search->ordered($query, $filters)->paginate(20)->withQueryString();
        $categories = Category::select('categories.*')
            ->selectSub(Advert::where('status', AdvertStatus::Moderation)->selectRaw('COUNT(*)'), 'moderation_count')
            ->orderBy('name')->get()->keyBy('id');
        $moderationCount = (int) $categories->first()?->moderation_count;
        foreach ($categories as $category) {
            $category->setRelation('parent', $categories->get($category->parent_id));
        }
        foreach ($adverts as $advert) {
            $advert->setRelation('category', $categories->get($advert->category_id));
        }

        return view('adverts.index', compact('adverts', 'categories', 'filters', 'moderationCount'));
    }

    public function show(Advert $advert)
    {
        $advert->load(['author', 'category.parent', 'photos']);
        $history = $advert->history()->with(['moderator', 'declineReason'])->paginate(20, ['*'], 'history_page')->withQueryString();
        $services = $advert->services()->with(['creator', 'disabler'])->orderByDesc('starts_at')
            ->orderByDesc('id')->paginate(20, ['*'], 'services_page')->withQueryString();
        $counts = $advert->author->adverts()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $reasons = DeclineReason::orderBy('id')->get();

        return view('adverts.show', compact('advert', 'history', 'services', 'counts', 'reasons'));
    }

    public function status(StatusRequest $request, Advert $advert, ModerationService $service)
    {
        $service->changeStatus($advert, $request->user(), $request->validated());

        return $request->expectsJson() ? response()->noContent() : $this->detail($advert, 'Статус изменён.');
    }

    public function attach(AttachServiceRequest $request, Advert $advert, ModerationService $service)
    {
        $id = $service->attach($advert, $request->user(), ServiceType::from($request->validated('type')));

        return $request->expectsJson() ? response()->json(['id' => $id], 201) : $this->detail($advert, 'Услуга подключена.');
    }

    public function disable(Request $request, Advert $advert, int $serviceId, ModerationService $service)
    {
        $service->disable($advert, $request->user(), $serviceId);

        return $request->expectsJson() ? response()->noContent() : $this->detail($advert, 'Услуга отключена.');
    }

    public function export(AdvertFilterRequest $request, AdvertExport $export)
    {
        return $export->download($request->validated(), $request->user());
    }

    private function detail(Advert $advert, string $message)
    {
        return redirect()->route('adverts.show', $advert)->with('notice', $message);
    }
}
