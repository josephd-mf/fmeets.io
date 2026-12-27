@extends('layouts.dashboard')

@section('title', $organisation ? 'Edit organisation' : 'Create organisation')

@section('content')
    <h1>{{ $organisation ? 'Edit organisation' : 'Create organisation' }}</h1>
    <section class="dashboard-panel">
        <form method="post" action="{{ $organisation ? route('dashboard.organisations.update', $organisation) : route('dashboard.organisations.store') }}">
            @csrf
            @if ($organisation) @method('PATCH') @endif
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', $organisation?->name) }}" maxlength="255" required>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4">{{ old('description', $organisation?->description) }}</textarea>
            <label for="address-1">Address line 1</label>
            <input id="address-1" name="address_1" value="{{ old('address_1', $organisation?->address_1) }}" maxlength="255">
            <label for="address-2">Address line 2</label>
            <input id="address-2" name="address_2" value="{{ old('address_2', $organisation?->address_2) }}" maxlength="255">
            <label for="town-city">Town or city</label>
            <input id="town-city" name="town_city" value="{{ old('town_city', $organisation?->town_city) }}" maxlength="255" required>
            <label for="post-code">Postcode</label>
            <input id="post-code" name="post_code" value="{{ old('post_code', $organisation?->post_code) }}" maxlength="255" required>
            <label for="admin-email">Contact email (optional)</label>
            <input id="admin-email" type="email" name="admin_email" value="{{ old('admin_email', $organisation?->admin_email) }}" maxlength="255">
            <button type="submit" class="primary-button">{{ $organisation ? 'Save changes' : 'Create organisation' }}</button>
        </form>
    </section>
@endsection
