@extends('backend.layout')

@section('title', __('site.admin.about_page'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-info-circle apl-title-ico"></i> {{ __('site.admin.about_page') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.about_page') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.pages.about.edit') }}" class="apl-tab active">
            <i class="fas fa-pen-to-square"></i> {{ __('site.admin.edit') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('pages.about') }}" target="_blank" class="apl-exportbtn">
            <i class="fas fa-arrow-up-right-from-square"></i> {{ __('site.admin.view_page') }}
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.pages.about.update') }}">
    @csrf
    @method('PUT')

    <div class="apf-card">
        <h3 class="apf-heading"><i class="fas fa-circle-info apf-heading-ico"></i> {{ __('site.admin.about_page') }}</h3>
        <div class="apf-hint" style="margin:-12px 0 16px;">{{ __('site.admin.site_settings_note') }} {{ __('site.admin.page_content_hint') }}</div>

        @foreach ($sections as $section)
            <div class="apf-row">
                <div class="apf-group">
                    <label>{{ $section['label'] }} (EN)</label>
                    <textarea name="{{ $section['key'] }}" rows="{{ $section['rows'] }}">{{ old($section['key'], $section['en']) }}</textarea>
                </div>
                <div class="apf-group">
                    <label>{{ $section['label'] }} (BN)</label>
                    <textarea name="{{ $section['key'] }}_bn" rows="{{ $section['rows'] }}">{{ old($section['key'] . '_bn', $section['bn']) }}</textarea>
                </div>
            </div>
        @endforeach

        <div class="apf-row">
            <div class="apf-group">
                <label>{{ __('site.about.since') }}</label>
                <input type="text" name="about_since" value="{{ old('about_since', $since) }}">
            </div>
        </div>

        <div class="apf-actions">
            <a href="{{ route('admin.dashboard') }}" class="apf-cancel">
                <i class="fas fa-arrow-left"></i> {{ __('site.admin.cancel') }}
            </a>
            <button type="reset" class="apf-reset">
                <i class="fas fa-undo-alt"></i> {{ __('site.admin.reset') }}
            </button>
            <button type="submit" class="apf-submit">
                <i class="fas fa-save"></i> {{ __('site.admin.save') }}
            </button>
        </div>
    </div>
</form>
@endsection
