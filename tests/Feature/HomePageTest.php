<?php

test('the home page responds with 200', function () {
    $this->withoutVite()->get('/')->assertOk();
});
