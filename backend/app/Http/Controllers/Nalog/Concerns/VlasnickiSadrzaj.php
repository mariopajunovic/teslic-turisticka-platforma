<?php

namespace App\Http\Controllers\Nalog\Concerns;

use App\Enums\ContentStatus;
use App\Http\Controllers\SecureMediaController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait VlasnickiSadrzaj
{
    protected function sacuvajSadrzaj(Model $model, array $data, Request $request, string $tip): void
    {
        $payload = collect($data)->except(['action', 'naslovna', 'galerija'])->all();

        if ($model->exists && $model->status === ContentStatus::Objavljeno) {
            $model->pending = $payload;
            $model->pending_reason = null;
            $model->save();
            $this->dodajMedije($model, $request, '_pending');
            $this->obavijestiOrg($model, $tip, true);

            return;
        }

        $model->popuniIz($payload);
        $model->status = $data['action'] === 'posalji' ? ContentStatus::Poslano : ContentStatus::Nacrt;
        if ($data['action'] === 'posalji') {
            $model->rejection_reason = null;
        }
        $model->save();
        $this->dodajMedije($model, $request, '');

        if ($model->status === ContentStatus::Poslano) {
            $this->obavijestiOrg($model, $tip, false);
        }
    }

    protected function dodajMedije(Model $model, Request $request, string $sufiks): void
    {
        if ($request->hasFile('naslovna')) {
            $model->addMediaFromRequest('naslovna')->toMediaCollection('naslovna'.$sufiks);
        }

        foreach ($request->file('galerija', []) as $file) {
            $model->addMedia($file)->toMediaCollection('galerija'.$sufiks);
        }
    }

    protected function obavijestiOrg(Model $model, string $tip, bool $izmjena): void
    {
        \App\Support\OrgNotifier::send(new \App\Notifications\OrgSadrzajNaOdobrenju(
            $tip,
            (string) $model->naslov,
            (string) (auth()->user()->name ?? ''),
            $izmjena,
        ));
    }

    protected function medijiPodaci(Model $model): array
    {
        $url = fn (Media $m) => str_ends_with($m->collection_name, '_pending') ? SecureMediaController::url($m) : $m->getUrl();

        return [
            'naslovna' => ($mp = $model->getFirstMedia('naslovna_pending')) ? $url($mp) : ($model->getFirstMediaUrl('naslovna') ?: null),
            'galerija' => $model->getMedia('galerija')->map(fn (Media $m) => ['id' => $m->id, 'src' => $m->getUrl(), 'naCekanju' => false])
                ->concat($model->getMedia('galerija_pending')->map(fn (Media $m) => ['id' => $m->id, 'src' => $url($m), 'naCekanju' => true]))
                ->values()->all(),
            'status' => $model->status->badge(),
            'objavljeno' => $model->status === ContentStatus::Objavljeno,
            'imaPending' => $model->pending !== null,
            'vraceno' => $model->pending_reason,
            'razlogOdbijanja' => in_array($model->status, [ContentStatus::Odbijeno, ContentStatus::Nacrt], true) ? $model->rejection_reason : null,
            'razlogTip' => $model->status === ContentStatus::Odbijeno ? 'odbijeno' : 'vraceno',
        ];
    }

    protected function obrisiMedij(Media $media, string $klasa): RedirectResponse
    {
        abort_unless(
            $media->model_type === $klasa && $klasa::where('id', $media->model_id)->where('user_id', auth()->id())->exists(),
            403
        );

        $media->delete();

        return back()->with('status', 'Fotografija je uklonjena.');
    }
}
