<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AtomPay\AtomPayService;
use App\Service\AtomPay\AtomResponseService;
use Cake\Core\Configure;
use Cake\Http\Response;
use Throwable;

/**
 * NTT DATA Payment Gateway checkout (OTSv2 ORDER_API).
 */
class AtomPayController extends AppController
{
    /**
     * Creates an order and renders the checkout page.
     *
     * @param \App\Service\AtomPay\AtomPayService $atomPay Order service.
     * @return \Cake\Http\Response|null
     */
    public function index(AtomPayService $atomPay): ?Response
    {
        $config = (array)Configure::read('AtomPay');
        $txnId = uniqid();

        try {
            $atomTokenId = $atomPay->requestTokenId($config, $txnId, date('Y-m-d H:i:s'));
        } catch (Throwable $e) {
            $this->log('AtomPay request failed: ' . $e->getMessage(), 'error');

            return $this->errorResponse('Unable to initiate the payment request. Please try again later.');
        }

        // Only these values reach the view; secrets and keys stay server side.
        $this->set('data', [
            'txnId' => $txnId,
            'amount' => $config['defaultAmount'],
            'product' => $config['product'],
            'merchId' => $config['merchId'],
            'custEmail' => $config['custEmail'],
            'custMobile' => $config['custMobile'],
            'returnUrl' => $config['returnUrl'],
            'checkoutScript' => $config['checkoutScript'],
            'mode' => $config['mode'],
        ]);
        $this->set('atomTokenId', $atomTokenId);
        $this->set('requestJson', $this->debugJson($atomPay->getLastRequestPayload()));
        $this->viewBuilder()->disableAutoLayout();

        return null;
    }

    /**
     * Handles the gateway callback posted to the return URL.
     *
     * @param \App\Service\AtomPay\AtomResponseService $atomResponse Callback service.
     * @return \Cake\Http\Response|null
     */
    public function response(AtomResponseService $atomResponse): ?Response
    {
        $this->request->allowMethod(['post']);
        $encData = $this->request->getData('encData');

        try {
            $result = $atomResponse->process(
                is_string($encData) ? $encData : '',
                (string)Configure::read('AtomPay.respEncKey')
            );
        } catch (Throwable $e) {
            $this->log('AtomPay response processing failed: ' . $e->getMessage(), 'error');

            return $this->errorResponse('Unable to process the payment response. Please try again later.');
        }

        $this->set('result', $result);
        $this->set('responseJson', $this->debugJson($result['raw']));
        $this->viewBuilder()->disableAutoLayout();

        return null;
    }

    /**
     * Pretty JSON for the on-page inspector, available in debug mode only.
     *
     * @param array|null $data Payload.
     * @return string|null
     */
    private function debugJson(?array $data): ?string
    {
        if (!Configure::read('debug')) {
            return null;
        }

        return (string)json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param string $message Message safe to show to the customer.
     * @return \Cake\Http\Response
     */
    private function errorResponse(string $message): Response
    {
        return $this->response
            ->withStatus(500)
            ->withType('text/plain')
            ->withStringBody($message);
    }
}
