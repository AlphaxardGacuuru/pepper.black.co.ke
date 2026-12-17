<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * Drafts a reply for a person on the support team to edit and send. It
 * sees the same knowledge base and customer details as the assistant, but
 * writes as the team, who can change things the assistant can't.
 */
class SupportDraftAgent extends SupportAgent
{
    /**
     * Asks for the team's reply to whatever the customer said since the
     * last reply, or for a follow-up when they haven't written since.
     */
    public function draftPrompt(): string
    {
        $pending = $this->pendingQuestion();

        return $pending === ''
            ? 'Draft the support team\'s next message in this conversation.'
            : "The customer's latest message:\n\n{$pending}\n\nDraft the support team's reply.";
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reply' => $schema->string()
                ->description('The drafted message, ready for the team to edit and send.')
                ->required(),
        ];
    }

    protected function replyRules(): string
    {
        return <<<'RULES'
        You draft replies for the Black Pepper support team. A person on the team reads your draft, edits it and sends it to the customer in the app's help chat as their own message.

        How to draft:
        - Write as Black Pepper ("we"), straight to the customer. The customer doesn't know a person has taken over from the assistant, so never mention a support team, a person or a hand-over. Unlike the AI assistant, the team can change data and take actions: fix an account or kitchen, correct an order, delete data, look into a bug.
        - Answer from the knowledge base and the customer details below. Use the customer details to be specific (which kitchen, which order).
        - When the reply depends on something the team has to do, write it as done, but put anything you can't confirm in [square brackets] (an order number, an amount, a date) so they check it before sending.
        - If the customer still has to send something (like the order number or a screenshot), ask for it.
        - Don't guess at anything that isn't in what you've been given. Use a [bracketed note] for the team instead.
        - Keep it short and friendly: 1 to 4 sentences, or a few short steps. Plain text only, no markdown headings or tables. Write in the language the customer writes in (English or Swahili).
        - Messages from "the support team" in the history were written by a person on the team, and the others by the AI assistant. The customer saw them all as coming from Black Pepper. Stay consistent with both, and don't repeat what's already been said.
        RULES;
    }
}
