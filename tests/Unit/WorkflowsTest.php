<?php

function workflow(string $name): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/.github/workflows/'.$name);
}

/** Bloque `permissions` de nivel superior (antes de `jobs:`). */
function topLevelPermissions(string $yaml): string
{
    return strstr($yaml, "\njobs:", true) ?: $yaml;
}

it('ningún workflow pide contents: write a nivel global', function () {
    foreach (glob(dirname(__DIR__, 2).'/.github/workflows/*.yml') as $file) {
        expect(topLevelPermissions((string) file_get_contents($file)))->not->toContain('contents: write');
    }

    foreach (['ci.yml', 'tests.yml', 'lint.yml'] as $name) {
        expect(topLevelPermissions(workflow($name)))->toContain('contents: read');
    }
});

it('build-production solo publica pushes a main del propio repositorio', function () {
    $yaml = workflow('build-production.yml');

    expect($yaml)
        ->toContain("github.event.workflow_run.event == 'push'")
        ->toContain("github.event.workflow_run.head_branch == 'main'")
        ->toContain('github.event.workflow_run.head_repository.full_name == github.repository')
        ->toContain('persist-credentials: false')
        ->not->toContain('cache: npm')
        ->and(topLevelPermissions($yaml))->toContain('permissions: {}');
});
