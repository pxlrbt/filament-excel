<?php

use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Tests\Fixtures\Post;
use pxlrbt\FilamentExcel\Tests\Fixtures\PostsTable;

use function Livewire\invade;

it('preserves the parent projection chosen by a beforeQuery callback across queued chunks', function () {
    $joined = Post::create(['title' => 'Joined']);
    foreach (['First', 'Second', 'Third'] as $title) {
        Post::create(['title' => $title, 'views' => $joined->id]);
    }

    $export = ExcelExport::make()
        ->model(Post::class)
        ->hydrate(new PostsTable)
        ->modifyQueryUsing(function (Builder $query) {
            $query->join('posts as related', 'posts.views', '=', 'related.id')
                ->orderBy('posts.id')
                ->beforeQuery(function ($query) {
                    $query->select('posts.*');
                });

            return $query;
        })
        ->queue();

    invade($export)->prepareQueuedExport();

    expect($export->query()->forPage(1, 2)->get()->pluck('title')->all())->toBe(['First', 'Second'])
        ->and($export->query()->forPage(2, 2)->first()->title)->toBe('Third');
});
