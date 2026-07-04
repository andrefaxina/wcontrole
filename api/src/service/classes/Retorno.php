<?php

declare(strict_types=1);

namespace App\Service\Classes;

class Retorno
{
    public bool $success = false;
    public string $details = '';
    public int $detailsSeverity = 0;
    /** @var mixed */
    public $Data = [];
    public array $Paging = [];
    public array $Errors = [];
    public array $Messages = [];

    public function setRespostaNegativa(string $details, string $error = ''): void
    {
        $this->success = false;
        $this->details = $details;
        if ($error !== '') {
            $this->Errors[] = ['iType' => '2', 'Msg' => $error];
        }
    }

    public function setRespostaPositiva(mixed $data = [], array $paging = [], string $message = ''): void
    {
        $this->success = true;
        $this->details = 'Ok';
        if ($message !== '') {
            $this->Messages[] = $message;
        }
        $this->Data = $data;
        $this->Paging = $paging;
    }

    public function setRespostaAlerta(string $details): void
    {
        $this->success = false;
        $this->details = $details;
        $this->detailsSeverity = 1;
    }

    public function setRespostaInfo(string $details): void
    {
        $this->success = true;
        $this->details = $details;
        $this->detailsSeverity = 2;
    }
}
