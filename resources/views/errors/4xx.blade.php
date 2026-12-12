{{--
    Vista genérica para cualquier error HTTP (4xx y 5xx, vía 5xx.blade.php).
    Laravel busca primero errors/{código}.blade.php; crear uno solo si un código necesita algo distinto.
--}}
@php
    $status = $exception->getStatusCode();

    // Textos propios de Laravel o distintos al estándar de Symfony
    $text = [
        419 => 'Page Expired',
        500 => 'Server Error',
    ][$status] ?? \Symfony\Component\HttpFoundation\Response::$statusTexts[$status] ?? 'Error';

    // En 403 se muestra el mensaje personalizado (abort(403, '...') / Policies), si existe
    $message = $status === 403 && $exception->getMessage() ? $exception->getMessage() : $text;
@endphp

@extends('errors::minimal')

@section('title', __($text))
@section('code', $status)
@section('message', __($message))