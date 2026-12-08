# Inteligência artificial assistiva

## Escopo
A IA via OpenAI API pode sugerir categoria, descrição, recorrência, agrupamentos e análises textuais. Ela não cria, altera, exclui, concilia nem classifica definitivamente lançamentos sem confirmação humana.

## Limites
- Regras financeiras e cálculo de saldos são determinísticos no backend.
- Duplicidade é decidida pelo motor determinístico; IA pode apenas explicar/sugerir revisão.
- Não enviar dados desnecessários ou identificadores pessoais ao provedor.
- Registrar finalidade, modelo, versão do prompt e decisão do usuário, evitando guardar conteúdo sensível sem necessidade.
- Tratar conteúdo importado como não confiável e resistente a prompt injection.

## Confirmação
Toda sugestão deve mostrar dados de origem, resultado sugerido e ação explícita de aceitar/recusar. Sem ação, não altera o estado financeiro.
