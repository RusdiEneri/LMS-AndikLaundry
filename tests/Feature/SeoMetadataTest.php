<?php

it('renders SEO metadata, hero OG preview image, and JSON-LD schema on the landing page', function () {
    $response = $this->get('/');

    $response->assertSuccessful();
    $response->assertSee('rel="canonical"', false);
    $response->assertSee('og:image', false);
    $response->assertSee('og-hero-preview.jpg', false);
    $response->assertSee('summary_large_image', false);
    $response->assertSee('DryCleaningOrLaundry', false);
    $response->assertSee('FAQPage', false);
    $response->assertSee('index, follow', false);
});

it('sets noindex on non-public authentication pages', function () {
    $response = $this->get('/login');

    $response->assertSuccessful();
    $response->assertSee('content="noindex, nofollow"', false);
});

it('serves valid XML sitemap with hero preview image', function () {
    $response = $this->get('/sitemap.xml');

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('application/xml');
    $response->assertSee('<urlset', false);
    $response->assertSee('og-hero-preview.jpg', false);
});

