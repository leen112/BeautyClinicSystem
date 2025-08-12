<?php

// namespace App\Exports;

// use App\Models\Reservation;
// use Maatwebsite\Excel\Concerns\FromCollection;
// use Maatwebsite\Excel\Concerns\WithHeadings;
// use Maatwebsite\Excel\Concerns\WithMapping; 

// class ReservationsExport implements FromCollection, WithHeadings, WithMapping
// {
//     /**
//     * @return \Illuminate\Support\Collection
//     */
//     public function collection()
//     {
//         // Fetch all reservations and load the related data we need
//         return Reservation::with(['user', 'specialist', 'service'])->get();
//     }

//     /**
//      * @return array
//      */
//     public function headings(): array
//     {
//         // the column headers for the CSV file
//         return [
//             'Reservation ID',
//             'Customer Name',
//             'Specialist Name',
//             'Service',
//             'Date',
//             'Time',
//             'Status',
//             'Payment Method',
//             'Total Price',
//         ];
//     }

//     /**
//      * @param Reservation $reservation
//      * @return array
//      */
//     public function map($reservation): array
//     {
//         // maps each reservation's data to the correct column
//         return [
//             $reservation->id,
//             $reservation->user->name,
//             $reservation->specialist->name,
//             $reservation->service->name,
//             $reservation->date,
//             $reservation->time,
//             $reservation->status,
//             $reservation->payment_method,
//             $reservation->total_price,
//         ];
//     }
// }