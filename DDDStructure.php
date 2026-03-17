<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DDDStructure extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:ddd 
                            {context : The Bounded Context (e.g., IdentityAccess)} 
                            {entity : The Root Entity (e.g., Role)}
                            {--E|event : Scaffold Domain Event}
                            {--O|vo : Scaffold Value Object}
                            {--X|exception : Scaffold Domain Exception}
                            {--R|resource : Scaffold API Resource (Presenter)}
                            {--P|policy : Scaffold Authorization Policy}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scaffolds a strict DDD directory structure and base classes for a given Bounded Context and Entity.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $context = Str::studly($this->argument('context'));
        $entity  = Str::studly($this->argument('entity'));
        $basePath = base_path("src/{$context}/{$entity}");

        // Guard clause: Prevent accidental overwrites of existing domain logic.
        if (File::exists($basePath)) {
            $this->error("Critical: Architecture boundaries for {$context}\\{$entity} already exist.");
            $this->line("Aborting operation to preserve domain integrity.");

            return Command::FAILURE;
        }

        $this->info("Scaffolding enterprise DDD structure for {$context}\\{$entity}...");

        // Define strict layer boundaries adhering to Clean Architecture principles.
        $directories = [
            // 1. Domain Layer (Pure business rules. Must not depend on Application or Infrastructure)
            "{$basePath}/Domain/Entities",
            "{$basePath}/Domain/Contracts",
            "{$basePath}/Domain/ValueObjects",
            "{$basePath}/Domain/Events",
            "{$basePath}/Domain/Exceptions",

            // 2. Application Layer (Orchestrates domain objects to perform specific use cases)
            "{$basePath}/Application/UseCases",
            "{$basePath}/Application/DTOs",

            // 3. Infrastructure Layer (Concrete implementations, DB access, external services)
            "{$basePath}/Infrastructure/Persistence/Repositories",
            "{$basePath}/Infrastructure/Persistence/DAOs",

            // 4. Presentation Layer (Delivery mechanism: HTTP, CLI, WebSockets. Interacts only with Application layer)
            "{$basePath}/Presentation/Controllers",
            "{$basePath}/Presentation/Routes",
            "{$basePath}/Presentation/Requests",
            "{$basePath}/Presentation/Resources",
            "{$basePath}/Presentation/Policies",
        ];

        foreach ($directories as $dir) {
            File::makeDirectory($dir, 0755, true, true);
        }

        $this->info("Architectural boundaries established successfully.");
        $this->newLine();

        $this->info("Generating base stubs across layers...");

        // Presentation Layer Generation
        $this->generateFromStub('route.stub', "{$basePath}/Presentation/Routes/api.php", $context, $entity);
        $this->generateFromStub('controller.stub', "{$basePath}/Presentation/Controllers/{$entity}Controller.php", $context, $entity);
        $this->generateFromStub('request.stub', "{$basePath}/Presentation/Requests/{$entity}Request.php", $context, $entity);

        // Infrastructure Layer Generation
        $this->generateFromStub('repository.stub', "{$basePath}/Infrastructure/Persistence/Repositories/Eloquent{$entity}Repository.php", $context, $entity);
        $this->generateFromStub('dao.stub', "{$basePath}/Infrastructure/Persistence/DAOs/{$entity}DAO.php", $context, $entity);

        // Application Layer Generation
        $this->generateFromStub('dto.stub', "{$basePath}/Application/DTOs/{$entity}DTO.php", $context, $entity);
        $this->generateFromStub('use_case.stub', "{$basePath}/Application/UseCases/Create{$entity}UseCase.php", $context, $entity);

        // Domain Layer Generation
        $this->generateFromStub('contract.stub', "{$basePath}/Domain/Contracts/{$entity}RepositoryInterface.php", $context, $entity);
        $this->generateFromStub('entity.stub', "{$basePath}/Domain/Entities/{$entity}.php", $context, $entity);

        $this->newLine();

        $this->info("Evaluating flags for advanced components...");
        $advancedGenerated = false;

        // Process optional domain and presentation components based on provided flags.
        if ($this->option('event')) {
            $this->generateFromStub('event.stub', "{$basePath}/Domain/Events/{$entity}CreatedEvent.php", $context, $entity);
            $advancedGenerated = true;
        }
        if ($this->option('vo')) {
            $this->generateFromStub('value_object.stub', "{$basePath}/Domain/ValueObjects/{$entity}NameVO.php", $context, $entity);
            $advancedGenerated = true;
        }
        if ($this->option('exception')) {
            $this->generateFromStub('exception.stub', "{$basePath}/Domain/Exceptions/{$entity}NotFoundException.php", $context, $entity);
            $advancedGenerated = true;
        }
        if ($this->option('resource')) {
            $this->generateFromStub('api_resource.stub', "{$basePath}/Presentation/Resources/{$entity}Resource.php", $context, $entity);
            $advancedGenerated = true;
        }
        if ($this->option('policy')) {
            $this->generateFromStub('policy.stub', "{$basePath}/Presentation/Policies/{$entity}Policy.php", $context, $entity);
            $advancedGenerated = true;
        }

        if (!$advancedGenerated) {
            $this->line("No advanced components requested. (Use --help for available options).");
        }

        $this->newLine();
        $this->info("DDD Scaffolding for {$entity} completed successfully.");

        return Command::SUCCESS;
    }

    /**
     * Reads a stub file, replaces placeholders, and writes it to the destination path.
     *
     * @param string $stubName
     * @param string $destination
     * @param string $context
     * @param string $entity
     * @return void
     */
    private function generateFromStub(string $stubName, string $destination, string $context, string $entity): void
    {
        $stubPath = base_path("stubs/ddd/{$stubName}");

        if (!File::exists($stubPath)) {
            $this->error("Missing stub file: {$stubPath}. Bypassing generation.");
            return;
        }

        $content = File::get($stubPath);

        // Resolve structural placeholders
        $content = str_replace(
            ['{{Context}}', '{{Entity}}', '{{context_lower}}', '{{entity_lower}}'],
            [$context, $entity, Str::lower($context), Str::lower($entity)],
            $content
        );

        File::put($destination, $content);

        // Output relative path for cleaner console feedback
        $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $destination);
        $this->line("<fg=green>✓ Generated:</> {$relativePath}");
    }
}
