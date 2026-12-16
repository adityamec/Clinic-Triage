<?php
declare(strict_types=1);

// Enums are the single list of allowed values (used for dropdowns AND validation).
enum Department: string
{
    case General = 'General Medicine';
    case Cardiology = 'Cardiology';
    case Orthopedics = 'Orthopedics';
    case Pediatrics = 'Pediatrics';
}

enum Priority: string
{
    case Normal = 'Normal';
    case Urgent = 'Urgent';
    case Critical = 'Critical';
}

enum Status: string
{
    case Waiting = 'Waiting';
    case Completed = 'Completed';
}
