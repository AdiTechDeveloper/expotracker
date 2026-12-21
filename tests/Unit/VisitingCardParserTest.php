<?php

namespace Tests\Unit;

use App\Services\Ocr\VisitingCardParser;
use Tests\TestCase;

class VisitingCardParserTest extends TestCase
{
    private function parse(string $text): array
    {
        return (new VisitingCardParser)->parse($text);
    }

    public function test_typical_indian_card_with_mobile_and_landline(): void
    {
        $f = $this->parse(<<<'TXT'
            SHREE GANESH ENGINEERING PVT. LTD.
            Rajesh K. Patel
            Managing Director
            Plot No. 45, GIDC Estate, Vatva,
            Ahmedabad - 382445, Gujarat
            Tel: 079 2583 1234
            Mob: +91 98250 12345
            Email: rajesh@shreeganesh.co.in
            www.shreeganesh.co.in
            TXT);

        $this->assertSame('Rajesh K. Patel', $f['name']);
        $this->assertSame('Managing Director', $f['designation']);
        $this->assertSame('SHREE GANESH ENGINEERING PVT. LTD.', $f['company_name']);
        $this->assertSame('+919825012345', $f['mobile']);
        $this->assertSame('rajesh@shreeganesh.co.in', $f['email']);
        $this->assertSame('https://www.shreeganesh.co.in', $f['website']);
        $this->assertStringContainsString('GIDC Estate', $f['address']);
        $this->assertStringContainsString('382445', $f['address']);
        $this->assertSame('Ahmedabad', $f['city']);
    }

    public function test_landline_first_still_picks_the_mobile(): void
    {
        $f = $this->parse(<<<'TXT'
            Priya Sharma
            Sales Manager
            Sunrise Polymers LLP
            Ph: 022-2678 9900 | M: 9820098200
            priya.sharma@sunrisepolymers.com
            TXT);

        $this->assertSame('+919820098200', $f['mobile']);
        $this->assertSame('Priya Sharma', $f['name']);
        $this->assertSame('Sales Manager', $f['designation']);
        $this->assertSame('Sunrise Polymers LLP', $f['company_name']);
    }

    public function test_name_and_designation_on_one_line_and_international_number(): void
    {
        $f = $this->parse(<<<'TXT'
            Gulf Trading Enterprises
            Ahmed Khan - Purchase Executive
            +971 50 123 4567
            Fax: +971 4 222 3333
            ahmed @ gulftrading.ae
            Office 1203, Business Bay Tower, Dubai
            TXT);

        $this->assertSame('Ahmed Khan', $f['name']);
        $this->assertSame('Purchase Executive', $f['designation']);
        $this->assertSame('+971501234567', $f['mobile']);
        $this->assertSame('ahmed@gulftrading.ae', $f['email']);
        $this->assertSame('Gulf Trading Enterprises', $f['company_name']);
        $this->assertSame('Dubai', $f['city']);
    }

    public function test_all_caps_name_is_title_cased_and_company_fallback(): void
    {
        $f = $this->parse(<<<'TXT'
            KRISHNA AGRO
            AMIT VERMA
            Proprietor
            Cell 09414012345
            Main Market Road, Jodhpur 342001
            TXT);

        $this->assertSame('Amit Verma', $f['name']);
        $this->assertSame('Proprietor', $f['designation']);
        $this->assertSame('KRISHNA AGRO', $f['company_name']);
        $this->assertSame('+919414012345', $f['mobile']);
        $this->assertSame('Jodhpur', $f['city']);
    }

    public function test_pincode_is_not_mistaken_for_a_phone_and_empty_text_is_safe(): void
    {
        $f = $this->parse("Neha Joshi\nDesigner\nBlue Studio\n411001\n");
        $this->assertNull($f['mobile']);
        $this->assertSame('Neha Joshi', $f['name']);

        $empty = $this->parse('');
        $this->assertNull($empty['name']);
        $this->assertNull($empty['mobile']);
    }
}
