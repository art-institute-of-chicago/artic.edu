@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::input
        name='title'
        label='Title'
    />

    <x-twill::input
        name='intro'
        label='Intro'
    />
@stop

@section('fieldsets')
    <x-twill::formFieldset title="Content" id="content">
        <x-twill::block-editor name='default' />
    </x-twill::formFieldset>
@stop
