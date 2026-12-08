<?php

namespace App\Services;

use App\Representante;
use App\Contracts\RepresentanteServiceInterface;
use App\Repositories\GerentiRepositoryInterface;
use Carbon\Carbon;

class RepresentanteService implements RepresentanteServiceInterface {

    // private $variaveisLog;

    public function __construct()
    {
    
    }

    private function verificaSeAtivo($cpf_cnpj)
    {
        $cpfCnpj = apenasNumerosLetras($cpf_cnpj);
        $representante = Representante::where('cpf_cnpj', $cpfCnpj)->first();

        if(isset($representante)) 
        {
            if($representante->ativo === 0)
                return [
                    'message' => 'Por favor, acesse o email informado no momento do cadastro para verificar sua conta.',
                    'class' => 'alert-warning'
                ];
            else 
                return [];
        } else
            return [
                'message' => 'Senha incorreta e/ou CPF/CNPJ não encontrado.',
                'class' => 'alert-danger'
            ];
    }

    private function verificaGerentiLogin($cpfCnpj, GerentiRepositoryInterface $gerenti)
    {
        $cpfCnpj = apenasNumerosLetras($cpfCnpj);
        $registro = Representante::where('cpf_cnpj', $cpfCnpj)->first();

        if(isset($registro)) {
            $checkGerenti = $gerenti->gerentiChecaLogin($registro->registro_core, $cpfCnpj);

            if($checkGerenti === false) 
                return [
                    'message' => 'Desculpe, mas o cadastro informado não está corretamente inscrito no Core-SP. Por favor, verifique se todas as informações foram inseridas corretamente.',
                    'class' => 'alert-danger'
                ];
            return [];
        }
    }

    public function verificaAtivoAndGerenti($cpfCnpj, GerentiRepositoryInterface $gerenti)
    {
        $ativo = $this->verificaSeAtivo($cpfCnpj);

        if(!empty($ativo))
            return $ativo;
        return $this->verificaGerentiLogin($cpfCnpj, $gerenti);
    }

    public function getRepresentanteByCpfCnpj($cpfCnpj)
    {
        $cpfCnpj = apenasNumerosLetras($cpfCnpj);
        return Representante::where('cpf_cnpj', $cpfCnpj)->where('ativo', 1)->first();
    }

    public function getDadosInscricaoCurso($rep, GerentiRepositoryInterface $gerenti)
    {
        $situacao = trim($gerenti->gerentiStatus($rep->ass_id));
        $tel = $rep->getContatosTipoTelefone($gerenti);
        $rep->telefone = empty($tel) ? '' : $tel[array_keys($tel)[0]]['CXP_VALOR'];
        $rep->registro_core = $gerenti->gerentiAtivo(apenasNumerosLetras($rep->cpf_cnpj))[0]['REGISTRONUM'];

        return [
            'situacao' => $situacao,
            'user_rep' => $rep,
        ];
    }

    public function registrarUltimoAcesso($cpfCnpj)
    {
        $cpfCnpj = apenasNumerosLetras($cpfCnpj);
        return Representante::where('cpf_cnpj', $cpfCnpj)->first()->registrarUltimoAcesso();
    }

    public function criarRepresentante($dados)
    {
        \Log::channel('interno')->info('[Rotina Portal - Recebido Homologado] - ' . json_encode($dados, JSON_FORCE_OBJECT));

        try {
            $dados = is_array($dados) ? $dados : json_decode($dados, true);

            $cpfCnpj = apenasNumerosLetras($dados['CPF_CNPJ']);
            $total = Representante::where('cpf_cnpj', $cpfCnpj)->withTrashed()->count();

            if($total > 0)
                return null;

            Representante::create([
                'nome' => $dados['NOME'],
                'ass_id' => $dados['ASS_ID'],
                'registro_core' => apenasNumeros($dados['REGISTRO']),
                'cpf_cnpj' => $cpfCnpj,
                'email' => $dados['EMAIL'],
                'ativo' => 0,
                'aceite' => 0,
                'password' => bcrypt(strval(time()) . $cpfCnpj)
            ]);
        } catch (\Exception $e) {
            \Log::error('[Erro: '.$e->getMessage().'], [Código: '.$e->getCode().'], [Arquivo: '.$e->getFile().'], [Linha: '.$e->getLine().']');
        }
        
        // \Log::channel('interno')->info('[Rotina Portal - Criado Homologado] - ' . json_encode($rc->toArray(), JSON_FORCE_OBJECT));
    }
}
