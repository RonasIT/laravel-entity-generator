<?php

namespace RonasIT\EntityGenerator\Tests;

use RonasIT\EntityGenerator\DTO\RelationsDTO;
use RonasIT\EntityGenerator\Events\WarningEvent;
use RonasIT\EntityGenerator\Exceptions\ResourceAlreadyExistsException;
use RonasIT\EntityGenerator\Generators\SeederGenerator;
use RonasIT\EntityGenerator\Tests\Support\Seeder\SeederGeneratorMockTrait;
use RonasIT\Larabuilder\Exceptions\NodeNotExistException;

class SeederGeneratorTest extends TestCase
{
    use SeederGeneratorMockTrait;

    public function testCreateSeeder()
    {
        app(SeederGenerator::class)
            ->setFields($this->getFieldsDTO())
            ->setRelations(new RelationsDTO(
                hasMany: ['Comment'],
                belongsTo: ['User'],
            ))
            ->setModel('Post')
            ->generate();

        $this->assertGeneratedFileEquals('database_seeder_created.php', 'database/seeders/DatabaseSeeder.php');
        $this->assertGeneratedFileEquals('post_seeder.php', 'database/seeders/PostSeeder.php');
    }

    public function testCreateSeederDatabaseSeederExists()
    {
        $this->mockFilesystem();

        app(SeederGenerator::class)
            ->setFields($this->getFieldsDTO())
            ->setRelations(new RelationsDTO(
                hasMany: ['Comment'],
                belongsTo: ['User'],
            ))
            ->setModel('Post')
            ->generate();

        $this->assertGeneratedFileEquals('database_seeder_modified.php', 'database/seeders/DatabaseSeeder.php');
        $this->assertGeneratedFileEquals('post_seeder.php', 'database/seeders/PostSeeder.php');
    }

    public function testCreateSeederDatabaseSeederAlreadyContainsCall()
    {
        $this->mockFilesystem('database_seeder_with_post_seeder.php');

        app(SeederGenerator::class)
            ->setFields($this->getFieldsDTO())
            ->setRelations(new RelationsDTO(
                hasMany: ['Comment'],
                belongsTo: ['User'],
            ))
            ->setModel('Post')
            ->generate();

        $this->assertGeneratedFileEquals('database_seeder_with_post_seeder.php', 'database/seeders/DatabaseSeeder.php');
        $this->assertGeneratedFileEquals('post_seeder.php', 'database/seeders/PostSeeder.php');
    }

    public function testCreateSeederDatabaseSeederWithoutRunMethod()
    {
        $this->mockFilesystem('database_seeder_without_run.php');

        try {
            app(SeederGenerator::class)
                ->setFields($this->getFieldsDTO())
                ->setModel('Post')
                ->generate();

            $this->fail('NodeNotExistException was not thrown.');
        } catch (NodeNotExistException $exception) {
            $this->assertEquals("Method 'run' does not exist.", $exception->getMessage());
        }

        $this->assertGeneratedFileEquals('database_seeder_without_run.php', 'database/seeders/DatabaseSeeder.php');
        $this->assertFileDoesNotExist("{$this->generatedFileBasePath}/database/seeders/PostSeeder.php");
    }

    public function testCreateSeederEmptyDatabaseSeederStubNotExist()
    {
        config(['entity-generator.stubs.database_empty_seeder' => 'entity-generator::database_seed_empty']);

        app(SeederGenerator::class)
            ->setFields($this->getFieldsDTO())
            ->setRelations(new RelationsDTO(
                hasMany: ['Comment'],
                belongsTo: ['User'],
            ))
            ->setModel('Post')
            ->generate();

        $this->assertEventPushed(
            className: WarningEvent::class,
            message: 'Generation of database empty seeder has been skipped cause the view entity-generator::database_seed_empty from the config entity-generator.stubs.database_empty_seeder is not exists. Please check that config has the correct view name value.',
        );

        $this->assertFileDoesNotExist("{$this->generatedFileBasePath}/database/seeders/PostSeeder.php");
        $this->assertFileDoesNotExist('database/seeders/DatabaseSeeder.php');
    }

    public function testCreateSeederEntityDatabaseSeederStubNotExist()
    {
        config(['entity-generator.stubs.seeder' => 'incorrect_stub']);

        app(SeederGenerator::class)
            ->setFields($this->getFieldsDTO())
            ->setRelations(new RelationsDTO(
                hasMany: ['Comment'],
                belongsTo: ['User'],
            ))
            ->setModel('Post')
            ->generate();

        $this->assertEventPushed(
            className: WarningEvent::class,
            message: 'Generation of seeder has been skipped cause the view incorrect_stub from the config entity-generator.stubs.seeder is not exists. Please check that config has the correct view name value.',
        );

        $this->assertFileDoesNotExist("{$this->generatedFileBasePath}/database/seeders/PostSeeder.php");
        $this->assertFileDoesNotExist('database/seeders/DatabaseSeeder.php');
    }

    public function testSeederAlreadyExists()
    {
        $this->mockClass(SeederGenerator::class, [
            $this->classExistsMethodCall(['seeders', 'PostSeeder']),
        ]);

        $this->assertExceptionThrew(
            className: ResourceAlreadyExistsException::class,
            message: 'Cannot create PostSeeder cause it already exists. Remove database/seeders/PostSeeder.php and run command again.',
        );

        app(SeederGenerator::class)
            ->setModel('Post')
            ->generate();
    }
}
