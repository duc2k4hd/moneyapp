@props([
    'pageTitle' => null,
    'heading' => '',
])

@include('layouts.app', ['pageTitle' => $pageTitle, 'heading' => $heading, 'slot' => $slot])
