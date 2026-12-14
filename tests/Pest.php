<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Les tests de fonctionnalité utilisent la base MySQL « billetterie_testing »
| (voir phpunit.xml), remise à zéro à chaque test.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Suite Integration : les tables sont vidées entre les tests au lieu d'utiliser
| une transaction annulée, pour que l'index FULLTEXT d'InnoDB voie les données.
*/
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Integration');
