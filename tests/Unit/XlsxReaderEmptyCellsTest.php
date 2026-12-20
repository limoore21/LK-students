<?php

namespace Tests\Unit;

use App\Support\XlsxReader;
use PHPUnit\Framework\TestCase;

class XlsxReaderEmptyCellsTest extends TestCase
{
    public function test_empty_cell_does_not_consume_following_shared_string(): void
    {
        $xml = '<row><c r="A1"/><c r="B1" t="s"><v>98</v></c></row>';

        $rows = XlsxReader::parseSheet($xml, [98 => 'Lesson']);

        $this->assertSame([['', 'Lesson']], $rows);
    }

    public function test_empty_styled_cell_does_not_consume_following_number(): void
    {
        $xml = '<row><c r="A1" s="1"/><c r="B1"><v>42</v></c></row>';

        $rows = XlsxReader::parseSheet($xml);

        $this->assertSame([['', '42']], $rows);
    }
}