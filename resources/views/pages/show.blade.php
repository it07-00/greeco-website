@php
    $seoTitle = $page->meta_title ?: $page->title . ' | ' . config('app.name');
    $seoDescription = $page->meta_description ?: $page->excerpt;
    $canonical = $page->canonical_url ?: website_route('slug.show', $page->slug);
    $ogImage = $page->og_image
        ? asset('storage/' . $page->og_image)
        : asset('assets/images/og-default.jpg');
    $indexable = $page->is_indexable;

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => $page->title, 'url' => $canonical],
    ];
@endphp

@extends('layouts.app')

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />

    <div class="no-bottom no-top" id="content">
        <div id="top"></div>

        <x-greeco-page-banner
            :title="$page->title"
            :subtitle="$page->excerpt"
            :image="$ogImage"
            :breadcrumbs="$breadcrumbs"
        />

        <section>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="page-content">
                            {!! $page->content !!}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
