<?php

namespace App\Controller;

use App\DTO\CalculationRequest;
use App\Service\Calculator\InsuranceCalculatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/insurance/calculate', name: 'api_insurance_calculate', methods: ['POST'])]
final class CalculateInsuranceController extends AbstractController
{
    public function __construct(
        private readonly InsuranceCalculatorInterface $calculator,
    ) {
    }

    public function __invoke(#[MapRequestPayload] CalculationRequest $request): JsonResponse
    {
        return $this->json($this->calculator->calculate($request));
    }
}
