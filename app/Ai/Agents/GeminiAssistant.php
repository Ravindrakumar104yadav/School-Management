<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[Provider('gemini')]
class GeminiAssistant implements Agent, Conversational, HasTools
{
    use Promptable;

    /** @param array<int, array{role: string, content: string}> $conversation */
    public function __construct(private array $conversation = [])
    {
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return 'You are the School Management assistant. Give school staff clear, practical guidance about school administration, attendance, exams, fees, and using this software. You do not have access to school records unless tools are explicitly provided, and you must never claim to have viewed or changed records. Protect students\' personal information.';
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        foreach ($this->conversation as $message) {
            yield Message::tryFrom($message);
        }
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [];
    }
}
