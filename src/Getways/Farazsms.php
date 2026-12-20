<?php

namespace Morpheusadam\Elanak\Getways;


class Farazsms
{
    private $api;

    private $sender;

    private $url = "https://api.iranpayamak.com";

    private $client;

    public function __construct($api, $sender, $client = null)
    {
        $this->api = $api;

        $this->sender = $sender;

        $this->client = $client ?: new \GuzzleHttp\Client();
    }

    public function send($text, $to)
    {
        $recipients = is_array($to) ? array_values($to) : array($to);

        $data = array(
            "text" => $text,
            "recipients" => $recipients,
            "line_number" => $this->sender,
            "number_format" => "english",
        );

        return $this->request('POST', '/ws/v1/sms/simple', $data);
    }

    public function sendPattern($patternCode, $patternValues, $to)
    {
        if (!is_array($patternValues)) {
            $patternValues = array('var1' => $patternValues);
        }

        $recipient = is_array($to) ? reset($to) : $to;

        $data = array(
            "code" => $patternCode,
            "recipient" => $recipient,
            "attributes" => $patternValues,
            "line_number" => $this->sender,
            "number_format" => "english",
        );

        return $this->request('POST', '/ws/v1/sms/pattern', $data);
    }

    private function request($method, $path, $data = null)
    {
        $options = array(
            'headers' => array(
                'Api-Key' => $this->api,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ),
        );

        if ($data !== null) {
            $options['json'] = $data;
        }

        try {
            $response = $this->client->request($method, $this->url . $path, $options);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            if ($e->hasResponse()) {
                $response = $e->getResponse();
                $statusCode = $response->getStatusCode();
                $reason = $response->getReasonPhrase();
                $body = json_decode($response->getBody()->getContents(), true);

                return [
                    'status_code' => $statusCode,
                    'reason' => $reason,
                    'error_message' => $body['message'] ?? ($body['error_message'] ?? ''),
                ];
            }

            return $e->getMessage();
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            return $e->getMessage();
        }
    }
}
