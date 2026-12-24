<div class="admin-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px">
<label>Name<input name="name" required maxlength="80" value="{{ $category?->name }}"></label>
<label>Address<input name="slug" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ $category?->slug }}" placeholder="created from the name"></label>
<label>Icon<select name="icon">@foreach(\App\Http\Controllers\SupportAdminController::ICONS as $icon)<option @selected(($category?->icon ?? 'life-buoy')===$icon)>{{ $icon }}</option>@endforeach</select></label>
<label>Position<input name="position" type="number" min="0" max="999" value="{{ $category?->position ?? 0 }}"></label>
</div>
<label>Description<input name="description" maxlength="255" value="{{ $category?->description }}"></label>
