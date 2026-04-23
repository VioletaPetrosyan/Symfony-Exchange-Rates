<?php

namespace App\Tests\Service;

use App\DTO\CbrCurrencyData;
use App\Service\CbrXmlParser;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CbrXmlParserTest extends TestCase
{
    private function getSampleXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="windows-1251"?>
<ValCurs Date="23.04.2026" name="Foreign Currency Market">
    <Valute ID="R01235">
        <NumCode>840</NumCode>
        <CharCode>USD</CharCode>
        <Nominal>1</Nominal>
        <Name>Доллар США</Name>
        <Value>91,7500</Value>
        <VunitRate>91,7500</VunitRate>
    </Valute>
    <Valute ID="R01239">
        <NumCode>978</NumCode>
        <CharCode>EUR</CharCode>
        <Nominal>1</Nominal>
        <Name>Евро</Name>
        <Value>100,2134</Value>
        <VunitRate>100,2134</VunitRate>
    </Valute>
    <Valute ID="R01820">
        <NumCode>392</NumCode>
        <CharCode>JPY</CharCode>
        <Nominal>100</Nominal>
        <Name>Японских иен</Name>
        <Value>64,5107</Value>
        <VunitRate>0,645107</VunitRate>
    </Valute>
</ValCurs>
XML;
    }

    public function testParseExtractsDate(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $result = $parser->parse($this->getSampleXml());

        $this->assertInstanceOf(\DateTimeImmutable::class, $result['date']);
        $this->assertEquals('2026-04-23', $result['date']->format('Y-m-d'));
    }

    public function testParseExtractsCurrencies(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $result = $parser->parse($this->getSampleXml());

        $this->assertCount(3, $result['currencies']);
        $this->assertArrayHasKey('USD', $result['currencies']);
        $this->assertArrayHasKey('EUR', $result['currencies']);
        $this->assertArrayHasKey('JPY', $result['currencies']);
    }

    public function testParseHandlesCommaDecimalSeparator(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $result = $parser->parse($this->getSampleXml());

        $usd = $result['currencies']['USD'];
        $this->assertInstanceOf(CbrCurrencyData::class, $usd);
        $this->assertEqualsWithDelta(91.75, $usd->value, 0.0001);
    }

    public function testParseHandlesNominal(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $result = $parser->parse($this->getSampleXml());

        $jpy = $result['currencies']['JPY'];
        $this->assertEquals(100, $jpy->nominal);
        $this->assertEqualsWithDelta(64.5107, $jpy->value, 0.0001);
    }

    public function testParseSetsCorrectCharCodes(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $result = $parser->parse($this->getSampleXml());

        $eur = $result['currencies']['EUR'];
        $this->assertEquals('978', $eur->numCode);
        $this->assertEquals('EUR', $eur->charCode);
        $this->assertEquals(1, $eur->nominal);
    }

    public function testParseInvalidXmlThrowsException(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $parser = new CbrXmlParser($httpClient, 'http://example.com');

        $this->expectException(\Exception::class);
        $parser->parse('invalid xml content');
    }
}
