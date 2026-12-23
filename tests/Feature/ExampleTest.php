<?php

test('la page d\'accueil exige une session', function () {
    $this->get('/')->assertRedirect(route('login'));
});
