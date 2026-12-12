<?php

test('the home address sends people to the dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});
