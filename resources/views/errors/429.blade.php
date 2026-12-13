@extends('errors.layout')

@section('title', 'Too many requests')
@section('code', '429')
@section('heading', 'Too many requests')
@section('message', 'You are doing that too fast. Please wait a minute and try again.')
