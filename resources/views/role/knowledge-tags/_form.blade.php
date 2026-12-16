@php($tag = $data ?? null)

<div class="space-y-5">
    <x-crud.field name="name" label="Name" :value="$tag?->name" maxlength="100" is-required />
    <x-crud.field name="description" label="Description" type="textarea"
        :value="$tag?->description" maxlength="2000" rows="4" />
</div>
