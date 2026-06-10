<?php

namespace App\Filament\Resources\Movimentos\Pages;

use App\Filament\Resources\Movimentos\MovimentoResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Produto;
use App\Models\Movimento;

class CreateMovimento extends CreateRecord
{
    protected static string $resource = MovimentoResource::class;
    // Hook - Verificar se há estoque suficiente para saída
protected function beforeCreate(): void
{
    // Recebe os dados formulário/mutação
    $data = $this->data;

    // Busca o produto de forma segura (evita quebrar se o ID não existir)
    $produto = Produto::find($data['produto_id'] ?? null);

    if (!$produto) {
        Notification::make()
            ->danger()
            ->title('Erro')
            ->body('Produto não encontrado.')
            ->send();

        $this->halt();
    }

    $quantidade = (int) ($data['quantidade'] ?? 0);
    $tipo = $data['tipo'] ?? '';

    // Verificar se é uma saída ('s') e se o estoque é insuficiente
    if ($tipo === 's' && $quantidade > $produto->estoque) {
        
        // Notificar o usuário sobre o estoque insuficiente
        Notification::make()
            ->danger()
            ->title('Estoque Insuficiente!')
            ->body("O estoque de '{$produto->nome}' é de apenas {$produto->estoque}, mas você tentou retirar {$quantidade}.")
            ->send();

        // Impede a criação do movimento
        $this->halt(); 
    }
}
// Hook - Remover ou aumentar o estoque
protected function afterCreate(): void
{
    $movimento = $this->getRecord(); // Registro do movimento criado
    
    // Busca o produto associado através do relacionamento
    $produto = $movimento->produto; 

    // Early return: se o produto não existir por algum motivo, evita o erro Fatal
    if (!$produto) {
        return;
    }

    // Usando switch ou ifs explícitos para garantir que apenas 'e' e 's' façam alterações
    switch ($movimento->tipo) {
        case 'e':
            // Entrada: Aumentar o estoque
            $produto->increment('estoque', (int) $movimento->quantidade);
            break;

        case 's':
            // Saída: Diminuir o estoque
            $produto->decrement('estoque', (int) $movimento->quantidade);
            break;
            
        default:
            // Caso exista outro tipo de movimentação que não altere estoque diretamente
            break;
    }
}
}
