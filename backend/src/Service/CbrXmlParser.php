<?php

namespace App\Service;

use App\DTO\CbrCurrencyData;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CbrXmlParser
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $cbrUrl,
    ) {}

    /**
     * Fetch and parse the CBR daily XML.
     * @return array{date: \DateTimeImmutable, currencies: array<string, CbrCurrencyData>}
     */
    public function fetch(?\DateTimeImmutable $date = null): array
    {
        $url = $this->cbrUrl;
        if ($date !== null) {
            $url .= '?date_req=' . $date->format('d/m/Y');
        }

        $response = $this->httpClient->request('GET', $url);
        $xmlContent = $response->getContent();

        return $this->parse($xmlContent);
    }

    /**
     * Parse raw CBR XML content.
     * @return array{date: \DateTimeImmutable, currencies: array<string, CbrCurrencyData>}
     */
    public function parse(string $xmlContent): array
    {
        $xml = new \SimpleXMLElement($xmlContent);

        $dateStr = (string) $xml['Date'];
        $date = \DateTimeImmutable::createFromFormat('d.m.Y', $dateStr);
        if ($date === false) {
            throw new \RuntimeException("Failed to parse date from CBR XML: {$dateStr}");
        }
        $date = $date->setTime(0, 0);

        $currencies = [];
        foreach ($xml->Valute as $valute) {
            $charCode = (string) $valute->CharCode;
            $rawValue = str_replace(',', '.', (string) $valute->Value);
            $value = (float) $rawValue;

            $currencies[$charCode] = new CbrCurrencyData(
                numCode: (string) $valute->NumCode,
                charCode: $charCode,
                nominal: (int) $valute->Nominal,
                name: (string) $valute->Name,
                value: $value,
            );
        }

        return [
            'date' => $date,
            'currencies' => $currencies,
        ];
    }
}
