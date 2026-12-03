<?php

namespace AmjadIqbal\CommissionPlans\Tests;

use AmjadIqbal\CommissionPlans\Support\RuleCatalog;
use PHPUnit\Framework\TestCase;

/** Every rule in the catalog must be exercised by a fixture or a test tagged "@rule ID". */
class RuleCoverageTest extends TestCase
{
    public function test_every_rule_has_a_test(): void
    {
        $covered = [];
        foreach (glob(__DIR__.'/fixtures/*.json') as $file) {
            $covered[json_decode(file_get_contents($file), true)['rule']] = true;
        }
        foreach (glob(__DIR__.'/*Test.php') as $file) {
            if (basename($file) === 'RuleCoverageTest.php') {
                continue;
            }
            preg_match_all('/@rule\s+([A-Z]+-\d+)/', file_get_contents($file), $m);
            foreach ($m[1] as $id) {
                $covered[$id] = true;
            }
        }
        foreach (array_keys(RuleCatalog::RULES) as $id) {
            $this->assertArrayHasKey($id, $covered, "Rule {$id} has no test");
        }
        foreach (array_keys($covered) as $id) {
            $this->assertArrayHasKey($id, RuleCatalog::RULES, "Test references unknown rule {$id}");
        }
    }
}
