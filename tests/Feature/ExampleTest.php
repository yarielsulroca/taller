<?php

test('la raíz redirige al ingreso', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});
