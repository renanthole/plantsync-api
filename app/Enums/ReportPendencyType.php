<?php

namespace App\Enums;

/**
 * Pendências apontadas no relatório de acompanhamento e fechamento. As "a resolver"
 * deixam horas ou valores errados no período; as "a conferir" dependem de uma
 * avaliação da gestão, mas não impedem o fechamento.
 */
enum ReportPendencyType: string
{
    case MissingCheckOut            = 'missing_check_out';
    case CompletedWithoutAttendance = 'completed_without_attendance';
    case MissingValue               = 'missing_value';
    case PendingTransfer            = 'pending_transfer';
    case Absent                     = 'absent';
    case DurationDivergence         = 'duration_divergence';
    case ManualAttendance           = 'manual_attendance';
    case MissingSector              = 'missing_sector';
    case PendingUnavailability      = 'pending_unavailability';

    public const SEVERITY_RESOLVE = 'resolve';

    public const SEVERITY_REVIEW = 'review';

    public function severity(): string
    {
        return match ($this) {
            self::MissingCheckOut,
            self::CompletedWithoutAttendance,
            self::MissingValue,
            self::PendingTransfer => self::SEVERITY_RESOLVE,
            default               => self::SEVERITY_REVIEW,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::MissingCheckOut            => 'Sem check-out',
            self::CompletedWithoutAttendance => 'Concluído sem ponto completo',
            self::MissingValue               => 'Plantão sem valor',
            self::PendingTransfer            => 'Troca aguardando resposta',
            self::Absent                     => 'Sem registro de presença',
            self::DurationDivergence         => 'Duração diferente da escala',
            self::ManualAttendance           => 'Ponto lançado manualmente',
            self::MissingSector              => 'Plantão sem setor',
            self::PendingUnavailability      => 'Indisponibilidade aguardando análise',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::MissingCheckOut            => 'Plantão encerrado com check-in e sem check-out: as horas trabalhadas ficam zeradas.',
            self::CompletedWithoutAttendance => 'Marcado como concluído sem check-in ou check-out: conta como realizado, mas sem horas trabalhadas.',
            self::MissingValue               => 'Plantão encerrado sem valor calculado: verifique os valores cadastrados do profissional.',
            self::PendingTransfer            => 'Solicitação de troca ainda sem resposta: o responsável pelo plantão pode mudar.',
            self::Absent                     => 'Plantão encerrado sem check-in: confirme a falta ou lance o ponto esquecido.',
            self::DurationDivergence         => 'Horas trabalhadas diferentes das escaladas, além da tolerância.',
            self::ManualAttendance           => 'Registros feitos depois do plantão, sem biometria e com justificativa.',
            self::MissingSector              => 'Plantão fora das quebras por setor.',
            self::PendingUnavailability      => 'Grade enviada pelo profissional e ainda não analisada.',
        };
    }
}
