<?php

test('the landing page redirects to the about page', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('about'));
});
