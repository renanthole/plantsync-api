agent: 'agent'
description: 'Revisa código PHP focado em segurança'
---
Revise o código selecionado para vulnerabilidades de segurança.

Verifique especificamente:
1. SQL injection (queries sem bind parameters)
2. XSS (outputs sem escaping)
3. Mass assignment (fillable/guarded no model)
4. Autorização (políticas ausentes ou gates não verificados)
5. Exposição de dados sensíveis em respostas JSON
6. Validação de entrada insuficiente
7. CSRF (rotas não protegidas)

Para cada problema encontrado: descreva o risco, indique a linha e sugira a correção.
Classifique: CRÍTICO, ALTO, MÉDIO, BAIXO.