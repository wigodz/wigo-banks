# Wigo Banks — Documentação

Carteira financeira digital: usuários se cadastram, autenticam, **depositam**, **transferem**, **sacam** e podem **reverter** operações. Todo o histórico é auditável.

---

## Stack

- **Backend:** Laravel 13 (PHP 8.3+) — camadas Controller → Service → Repository.
- **Frontend:** Inertia.js + Vue 3 + TypeScript + Tailwind CSS 4 (SPA, sem API REST pública).
- **Dados:** MySQL 8.
- **Infra:** Docker (app, nginx, MySQL, Redis, Horizon, Mailhog).

---

## Arquitetura

```
HTTP (rotas web, sessão + CSRF)
  → Controller   (fino, só orquestra; valida via FormRequest)
  → Service      (regras de negócio; dispara eventos)
  → Repository   (único que acessa o banco)
  → Model + MySQL
```

Princípios:

- **Controller fino:** nenhuma regra de negócio, apenas orquestra.
- **Repository é dono das queries:** o Service nunca consulta o banco direto.
- **Service dispara eventos:** efeitos colaterais (e-mail, log) ficam em listeners.
- Scaffolding comum em `AbstractController/Service/Repository`; enums `MovementType` e `OperationType` evitam "magic numbers".

---

## Modelagem (ledger)

Não existe coluna `balance`. O saldo é **derivado** da soma dos lançamentos — fonte única de verdade, auditável e reversível.

A tabela central é `financial_statements`:

| Coluna | Significado |
| --- | --- |
| `hash` | Identificador público (HashIds); o `id` numérico nunca é exposto |
| `operation_type` | `Deposit`, `Transfer`, `Withdrawal`, `Reversal` |
| `type` | `Positive` (entrada) / `Negative` (saída) |
| `amount` | Valor em **centavos** (sem ponto flutuante) |
| `requester_id` | Quem originou a operação |
| `receiver_id` | Conta afetada pelo lançamento |
| `reference_id` | Liga lançamentos pares (transferência / reversão) |
| `reversed` | Marca o lançamento como já revertido |
| `deleted_at` | Soft delete — lançamentos nunca são apagados |

Saldo: `SUM(type = Positive ? +amount : -amount)` onde o usuário é `receiver`.

Uma **transferência** gera dois lançamentos atômicos (débito no remetente + crédito no destinatário) ligados por `reference_id`, dentro de `DB::transaction`.

---

## Funcionalidades

### Autenticação

- **Registro** e **login** por sessão (cookie + CSRF, sem token no navegador).
- **2FA no login:** código de 6 caracteres enviado por e-mail, com hash em cache (TTL 5 min) e fila dedicada (`login`, worker único).
- **Recuperação de senha** em 3 etapas:
  1. usuário informa o e-mail; se existir, recebe um código (TTL 10 min);
  2. confirma o código;
  3. define a nova senha.

### Carteira

- **Depósito** — lançamento positivo (soma ao saldo, mesmo se negativo).
- **Transferência** — valida saldo (`amount > 0` e `≤ saldo`); cria débito+crédito.
- **Saque** — confirmado por código enviado por e-mail.
- **Reversão** — cria lançamento(s) `Reversal` de tipo oposto e marca os envolvidos como `reversed`. Transferência reverte as duas pernas. Só o autor reverte; não há dupla reversão; reverter um lançamento positivo exige saldo.

---

## Logs e observabilidade

- **Auditoria via listeners:** cada ação-chave dispara um evento e um listener `Log{Event}` grava no canal **`audit`** (`storage/logs/audit.log`). Ações cobertas: registro, login, logout, código 2FA, código/redefinição de senha, depósito, transferência, código/conclusão de saque e reversão.
- **Log Viewer** (`opcodesio/log-viewer`) em **`/log-viewer`** para ler os logs. Acesso liberado em ambiente local; fora dele, só e-mails listados em `LOG_VIEWER_ALLOWED_EMAILS`.
- **Horizon** para as filas e **Mailhog** para inspecionar e-mails em dev.

---

## Segurança

- 2FA no login e confirmação de saque por código (hasheado, com TTL).
- **Rate limiting** (`throttle`) em login, registro, 2FA, recuperação de senha e saque.
- Sessão por cookie + CSRF; nenhum token Bearer no navegador. Logout revoga tokens de API.
- `hash` (HashIds) como id público; `id`, `password` e `remember_token` ocultos na serialização.
- Sem CRUD genérico de lançamentos: toda movimentação passa pelo `WalletService`.
- Transferência e reversão em `DB::transaction` (atomicidade).

---