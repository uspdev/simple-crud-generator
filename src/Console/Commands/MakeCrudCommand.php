<?php

namespace Uspdev\SimpleCrudGenerator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class MakeCrudCommand extends Command
{
    protected $signature = 'scg';
    protected $description = 'Gera um CRUD completo no padrão USP Dev via Stubs';

    protected array $generatedFiles = [];

    public function handle(): void
    {
        $modelName = $this->ask('Nome do Model (ex: Livro)');

        if (ucfirst($modelName) !== $modelName) {
            $this->error('O nome do Model deve iniciar com letra maiúscula!');
            return;
        }

        if (Str::endsWith(mb_strtolower($modelName), 's')) {
            $this->error('O nome do Model não pode terminar com a letra "s"!');
            return;
        }

        $fieldsInput = $this->ask('Campos separados por vírgula (ex: titulo, autor, ano)');
        $fields = array_filter(array_map('trim', explode(',', $fieldsInput)));

        // Nomenclaturas
        $modelPluralVar = Str::plural(Str::camel($modelName));
        $tableName = Str::plural(Str::snake($modelName));
        $modelVar = Str::camel($modelName);

        // Geração dos Arquivos usando os Stubs
        $this->generateMigration($tableName, $fields);
        $this->generateModel($modelName);
        $this->generateController($modelName, $modelVar, $modelPluralVar, $fields);
        $this->generateViews($modelPluralVar, $modelVar, $fields);
        $this->generateFormRequest($modelName, $fields);
        $this->generateDuskTest($modelName, $modelVar, $modelPluralVar, $fields);
        $this->appendRoutes($modelName, $modelPluralVar, $modelVar);

        $this->info("\n🚀 CRUD gerado com sucesso!\n");
        $this->info("Arquivos criados ou alterados:");
        foreach ($this->generatedFiles as $file) {
            $this->line(" - {$file}");
        }
    }

    protected function getStubContent(string $stubPath, array $replacements): string
    {
        $path = __DIR__ . "/../../../stubs/{$stubPath}";
        if (!File::exists($path)) {
            throw new \Exception("Stub não encontrado em: {$path}");
        }
        $content = File::get($path);
        foreach ($replacements as $key => $value) {
            $content = str_replace("{{ {$key} }}", $value, $content);
        }
        return $content;
    }

    protected function generateMigration(string $tableName, array $fields): void
    {
        $fieldsSchema = "";
        foreach ($fields as $field) {
            $fieldsSchema .= "            \$table->string('{$field}');\n";
        }

        $content = $this->getStubContent('migration.stub', [
            'tableName' => $tableName,
            'fieldsSchema' => $fieldsSchema
        ]);

        $fileName = date('Y_m_d_His') . "_create_{$tableName}_table.php";
        File::put(database_path("migrations/{$fileName}"), $content);
        $this->generatedFiles[] = "database/migrations/{$fileName}";
    }

    protected function generateModel(string $modelName): void
    {
        $content = $this->getStubContent('model.stub', [
            'modelName' => $modelName
        ]);

        File::put(app_path("Models/{$modelName}.php"), $content);
        $this->generatedFiles[] = "app/Models/{$modelName}.php";
    }

    protected function generateController(string $modelName, string $modelVar, string $modelPluralVar, array $fields): void
    {
        $assignments = "";
        foreach ($fields as $field) {
            $assignments .= "        \${$modelVar}->{$field} = \$request->{$field};\n";
        }

        $content = $this->getStubContent('controller.stub', [
            'modelName' => $modelName,
            'modelVar' => $modelVar,
            'modelPluralVar' => $modelPluralVar,
            'assignments' => $assignments,
            'firstField' => $fields[0] ?? 'id'
        ]);

        File::put(app_path("Http/Controllers/{$modelName}Controller.php"), $content);
        $this->generatedFiles[] = "app/Http/Controllers/{$modelName}Controller.php";
    }

    protected function generateViews(string $modelPluralVar, string $modelVar, array $fields): void
    {
        $viewDir = resource_path("views/{$modelPluralVar}");
        File::ensureDirectoryExists($viewDir);

        $firstField = $fields[0] ?? 'id';
        $secondField = $fields[1] ?? null;
        $thirdField = $fields[2] ?? null;

        // Create Inputs
        $createInputs = "";
        foreach ($fields as $field) {
            $createInputs .= "    " . ucfirst($field) . ": <input type=\"text\" name=\"{$field}\" value=\"{{old('{$field}')}}\">\n";
        }

        // Edit Inputs
        $editInputs = "";
        foreach ($fields as $field) {
            $editInputs .= "    " . ucfirst($field) . ": <input type=\"text\" name=\"{$field}\" value=\"{{ old('{$field}', \${$modelVar}->{$field}) }}\">\n";
        }

        // Show Details
        $showDetails = "";
        foreach ($fields as $index => $field) {
            $label = ucfirst($field);
            if ($index === 1) {
                $showDetails .= "{$label}: <i>{{ \${$modelVar}->{$field} }}</i> <br>\n";
            } elseif ($index === 2) {
                $showDetails .= "Ano de publicação: {{ \${$modelVar}->{$field} }} <br>\n";
            } else {
                $showDetails .= "{$label}: {{ \${$modelVar}->{$field} }} <br>\n";
            }
        }

        // Index Item Format
        $itemFormat = "<a href=\"/{$modelPluralVar}/{{ \${$modelVar}->id}}\">{{ \${$modelVar}->{$firstField} }}</a>";
        if ($secondField) $itemFormat .= ", por <i>{{ \${$modelVar}->{$secondField} }}</i>";
        if ($thirdField) $itemFormat .= " em {{ \${$modelVar}->{$thirdField} }}";

        // Salvar Blade Files
        $views = [
            'create.stub' => 'create.blade.php',
            'edit.stub'   => 'edit.blade.php',
            'show.stub'   => 'show.blade.php',
            'index.stub'  => 'index.blade.php',
        ];

        $replacements = [
            'modelPluralVar' => $modelPluralVar,
            'modelVar' => $modelVar,
            'modelSingularTitle' => ucfirst($modelVar),
            'createInputs' => $createInputs,
            'editInputs' => $editInputs,
            'showDetails' => $showDetails,
            'itemFormat' => $itemFormat
        ];

        foreach ($views as $stub => $file) {
            $content = $this->getStubContent("views/{$stub}", $replacements);
            File::put("{$viewDir}/{$file}", $content);
            $this->generatedFiles[] = "resources/views/{$modelPluralVar}/{$file}";
        }
    }

    protected function generateFormRequest(string $modelName, array $fields): void
    {
        $rulesArray = "";
        foreach ($fields as $field) {
            $rulesArray .= "            '{$field}' => 'required',\n";
        }

        $content = $this->getStubContent('request.stub', [
            'modelName' => $modelName,
            'rulesArray' => $rulesArray
        ]);

        File::ensureDirectoryExists(app_path('Http/Requests'));
        File::put(app_path("Http/Requests/{$modelName}Request.php"), $content);
        $this->generatedFiles[] = "app/Http/Requests/{$modelName}Request.php";
    }

    protected function generateDuskTest(string $modelName, string $modelVar, string $modelPluralVar, array $fields): void
    {
        $faker = \Illuminate\Container\Container::getInstance()->make(\Faker\Generator::class);

        $duskCreateTypes = "";
        $duskReadAsserts = "";
        $firstField = $fields[0] ?? 'id';
        $firstFieldValue = "";

        foreach ($fields as $index => $field) {
            // Gera um valor fictício aleatório baseado no nome do campo ou texto simples
            $fakeValue = match (strtolower($field)) {
                'titulo', 'title', 'nome', 'name' => $faker->sentence(3),
                'autor', 'author' => $faker->name(),
                'ano', 'year' => (string) $faker->year(),
                'email' => $faker->safeEmail(),
                'descricao', 'description' => $faker->paragraph(1),
                default => $faker->word(),
            };

            // Escapa aspas para não quebrar a string PHP gerada
            $fakeValue = addslashes($fakeValue);

            if ($index === 0) {
                $firstFieldValue = $fakeValue;
            }

            // Gera a linha de preenchimento para o Create
            $duskCreateTypes .= "                ->typeSlowly('{$field}', '{$fakeValue}')\n";

            // Gera as asserções para o Read
            if ($index > 0) {
                $duskReadAsserts .= "                ->assertSee('{$fakeValue}')\n";
            }
        }

        // Remove a última quebra de linha do Read Assert
        $duskReadAsserts = rtrim($duskReadAsserts, "\n");

        $content = $this->getStubContent('dusk.stub', [
            'modelName' => $modelName,
            'modelVar' => $modelVar,
            'modelPluralVar' => $modelPluralVar,
            'firstField' => $firstField,
            'firstFieldValue' => $firstFieldValue,
            'duskCreateTypes' => $duskCreateTypes,
            'duskReadAsserts' => $duskReadAsserts,
        ]);

        File::ensureDirectoryExists(base_path('tests/Browser'));
        File::put(base_path("tests/Browser/{$modelName}CrudTest.php"), $content);
        $this->generatedFiles[] = "tests/Browser/{$modelName}CrudTest.php";
    }

    protected function appendRoutes(string $modelName, string $modelPluralVar, string $modelVar): void
    {
        $routesPath = base_path('routes/web.php');

        $routes = "\nuse App\Http\Controllers\\{$modelName}Controller;\n\n";
        $routes .= "Route::get('/{$modelPluralVar}', [{$modelName}Controller::class,'index']);\n";
        $routes .= "Route::get('/{$modelPluralVar}/create', [{$modelName}Controller::class,'create']);\n";
        $routes .= "Route::post('/{$modelPluralVar}', [{$modelName}Controller::class,'store']);\n";
        $routes .= "Route::get('/{$modelPluralVar}/{{$modelVar}}', [{$modelName}Controller::class,'show']);\n";
        $routes .= "Route::get('/{$modelPluralVar}/{{$modelVar}}/edit', [{$modelName}Controller::class,'edit']);\n";
        $routes .= "Route::patch('/{$modelPluralVar}/{{$modelVar}}', [{$modelName}Controller::class,'update']);\n";
        $routes .= "Route::delete('/{$modelPluralVar}/{{$modelVar}}', [{$modelName}Controller::class,'destroy']);\n";

        File::append($routesPath, $routes);
        $this->generatedFiles[] = "routes/web.php (atualizado)";
    }
}
