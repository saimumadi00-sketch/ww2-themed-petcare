import { useEffect, useId, useMemo, useState } from 'react';
import PropTypes from 'prop-types';

const TAB_CONFIG = [
  { id: 'appointments', label: 'Appointments' },
  { id: 'prescriptions', label: 'Prescription List' },
];

const toNumberFlag = (value, fallback = 1) => {
  const parsed = Number(value);
  return Number.isNaN(parsed) ? fallback : parsed;
};

const isActiveAppointment = ({ ownerStatus, veterinarianStatus }) =>
  toNumberFlag(ownerStatus, 1) === 1 && toNumberFlag(veterinarianStatus, 1) === 1;

const getAppointmentStatus = ({ ownerStatus, veterinarianStatus }) => {
  if (toNumberFlag(ownerStatus, 1) === 0) {
    return 'Cancelled by Pet';
  }
  if (toNumberFlag(veterinarianStatus, 1) === 0) {
    return 'Cancelled by You';
  }
  return 'Active';
};

const statusBadgeClass = (status) => {
  if (status === 'Active') {
    return 'bg-emerald-100 text-emerald-700';
  }
  return 'bg-rose-100 text-rose-700';
};

/**
 * Veterinarian dashboard converted from the legacy PHP template.
 * Data previously fetched via mysqli loops is now passed as props.
 *
 * Usage:
 * <VeterinarianDashboard
 *   veterinarianName="Dr. Lee"
 *   appointments={appointments}
 *   prescriptions={prescriptions}
 *   onSearchOwnerContact={(query) => ...}
 *   onCancelAppointment={(appointmentId) => ...}
 *   onPrescribe={(appointment) => ...}
 * />
 */
const VeterinarianDashboard = ({
  veterinarianName,
  appointments,
  prescriptions,
  initialTab,
  onSearchOwnerContact,
  onCancelAppointment,
  onPrescribe,
  buildPrescribeHref,
  onLogout,
  logoutHref,
  isBusy,
}) => {
  const [activeTab, setActiveTab] = useState(initialTab);
  const [ownerContactQuery, setOwnerContactQuery] = useState('');
  const panelIdPrefix = useId();

  useEffect(() => {
    setActiveTab(initialTab === 'prescriptions' ? 'prescriptions' : 'appointments');
  }, [initialTab]);

  const normalizedAppointments = useMemo(
    () =>
      appointments.map((entry) => ({
        ...entry,
        status: getAppointmentStatus(entry),
        isActive: isActiveAppointment(entry),
      })),
    [appointments]
  );

  const handleSearchSubmit = (event) => {
    event.preventDefault();
    if (typeof onSearchOwnerContact === 'function') {
      onSearchOwnerContact(ownerContactQuery.trim());
    }
  };

  const handleCancelClick = (appointmentId) => {
    if (typeof onCancelAppointment === 'function') {
      onCancelAppointment(appointmentId);
    }
  };

  const handlePrescribeClick = (appointment) => {
    if (typeof onPrescribe === 'function') {
      onPrescribe(appointment);
    }
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-[#2a2015] via-[#2a2015] to-[#2a2015] text-slate-800">
      <header className="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
        <div className="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-8">
          <h1 className="text-lg font-semibold text-[#8b1a1a]">Veterinarian Dashboard</h1>

          <form
            className="flex flex-1 flex-wrap justify-end gap-2 md:max-w-md"
            onSubmit={handleSearchSubmit}
            role="search"
            aria-label="Search appointments by owner contact"
          >
            <label htmlFor="owner-contact-search" className="sr-only">
              Search owner contact
            </label>
            <input
              id="owner-contact-search"
              type="text"
              value={ownerContactQuery}
              onChange={(event) => setOwnerContactQuery(event.target.value)}
              placeholder="Search owner contact"
              className="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-[#8b1a1a] focus:outline-none focus:ring-2 focus:ring-emerald-100"
            />
            <button
              type="submit"
              disabled={isBusy}
              className="rounded-xl bg-[#1a1208] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#8b1a1a] disabled:cursor-not-allowed disabled:bg-slate-400"
            >
              Search
            </button>
          </form>

          {typeof onLogout === 'function' ? (
            <button
              type="button"
              onClick={onLogout}
              className="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            >
              Logout
            </button>
          ) : (
            <a
              href={logoutHref}
              className="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            >
              Logout
            </a>
          )}
        </div>
      </header>

      <main className="mx-auto max-w-7xl px-4 py-8 md:px-8">
        <section
          className="mb-4 rounded-xl bg-white/70 px-4 py-3 text-sm shadow"
          aria-label="Signed in veterinarian"
        >
          Welcome, Dr. <span className="font-semibold text-[#8b1a1a]">{veterinarianName}</span>
        </section>

        <div className="grid gap-6 md:grid-cols-12">
          <aside className="md:col-span-3">
            <nav
              className="rounded-2xl border border-slate-200 bg-white p-3 shadow-lg"
              role="tablist"
              aria-label="Dashboard sections"
            >
              {TAB_CONFIG.map((tab, index) => {
                const selected = activeTab === tab.id;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    role="tab"
                    aria-selected={selected}
                    aria-controls={`${panelIdPrefix}-panel-${tab.id}`}
                    id={`${panelIdPrefix}-tab-${tab.id}`}
                    onClick={() => setActiveTab(tab.id)}
                    className={`w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold transition ${
                      index > 0 ? 'mt-2 ' : ''
                    }${
                      selected
                        ? 'bg-[#d9c898] text-[#8b1a1a]'
                        : 'text-slate-600 hover:bg-slate-100'
                    }`}
                  >
                    {tab.label}
                  </button>
                );
              })}
            </nav>
          </aside>

          <section className="md:col-span-9">
            <section
              role="tabpanel"
              id={`${panelIdPrefix}-panel-appointments`}
              aria-labelledby={`${panelIdPrefix}-tab-appointments`}
              hidden={activeTab !== 'appointments'}
              className="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6"
            >
              <h2 className="text-2xl font-semibold text-slate-900">Appointments</h2>

              <div className="mt-5 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-200 text-sm">
                  <caption className="sr-only">Appointment list for assigned veterinarian</caption>
                  <thead className="bg-slate-50">
                    <tr>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">
                        Appointment ID
                      </th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Breed</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Contact</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Status</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Action</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Prescribe</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {normalizedAppointments.length === 0 ? (
                      <tr>
                        <td colSpan={12} className="px-3 py-6 text-center text-slate-500">
                          No appointments found.
                        </td>
                      </tr>
                    ) : (
                      normalizedAppointments.map((appointment) => (
                        <tr key={appointment.appointmentId}>
                          <td className="px-3 py-2">{appointment.petId}</td>
                          <td className="px-3 py-2">{appointment.appointmentId}</td>
                          <td className="px-3 py-2">{appointment.petName}</td>
                          <td className="px-3 py-2">{appointment.species}</td>
                          <td className="px-3 py-2">{appointment.breed}</td>
                          <td className="px-3 py-2">{appointment.ownerEmail}</td>
                          <td className="px-3 py-2">{appointment.ownerContact}</td>
                          <td className="px-3 py-2">{appointment.appointmentDate}</td>
                          <td className="px-3 py-2">{appointment.appointmentTime}</td>
                          <td className="px-3 py-2">
                            <span
                              className={`rounded-full px-2.5 py-1 text-xs font-semibold ${statusBadgeClass(
                                appointment.status
                              )}`}
                            >
                              {appointment.status}
                            </span>
                          </td>
                          <td className="px-3 py-2">
                            {appointment.isActive && typeof onCancelAppointment === 'function' ? (
                              <button
                                type="button"
                                onClick={() => handleCancelClick(appointment.appointmentId)}
                                disabled={isBusy}
                                className="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-500 disabled:cursor-not-allowed disabled:bg-slate-400"
                              >
                                Cancel
                              </button>
                            ) : (
                              <span className="text-xs text-slate-500">Cancelled</span>
                            )}
                          </td>
                          <td className="px-3 py-2">
                            {appointment.isActive ? (
                              typeof onPrescribe === 'function' ? (
                                <button
                                  type="button"
                                  onClick={() => handlePrescribeClick(appointment)}
                                  className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                                >
                                  Prescribe
                                </button>
                              ) : (
                                <a
                                  href={buildPrescribeHref(appointment)}
                                  className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                                >
                                  Prescribe
                                </a>
                              )
                            ) : (
                              <span className="text-xs text-slate-400">-</span>
                            )}
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </section>

            <section
              role="tabpanel"
              id={`${panelIdPrefix}-panel-prescriptions`}
              aria-labelledby={`${panelIdPrefix}-tab-prescriptions`}
              hidden={activeTab !== 'prescriptions'}
              className="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6"
            >
              <h2 className="text-2xl font-semibold text-slate-900">Prescription List</h2>

              <div className="mt-5 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-200 text-sm">
                  <caption className="sr-only">Prescription history for this veterinarian</caption>
                  <thead className="bg-slate-50">
                    <tr>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">
                        Appointment ID
                      </th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Diagnosis</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Allergies</th>
                      <th className="px-3 py-2 text-left font-semibold text-slate-700">Treatment</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {prescriptions.length === 0 ? (
                      <tr>
                        <td colSpan={9} className="px-3 py-6 text-center text-slate-500">
                          No prescriptions found.
                        </td>
                      </tr>
                    ) : (
                      prescriptions.map((entry) => (
                        <tr key={`${entry.appointmentId}-${entry.petId}`}>
                          <td className="px-3 py-2">{entry.petId}</td>
                          <td className="px-3 py-2">{entry.petName}</td>
                          <td className="px-3 py-2">{entry.species}</td>
                          <td className="px-3 py-2">{entry.appointmentId}</td>
                          <td className="px-3 py-2">{entry.appointmentDate}</td>
                          <td className="px-3 py-2">{entry.appointmentTime}</td>
                          <td className="px-3 py-2">{entry.diagnosis}</td>
                          <td className="px-3 py-2">{entry.allergies}</td>
                          <td className="px-3 py-2">{entry.treatmentPlan}</td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </section>
          </section>
        </div>
      </main>
    </div>
  );
};

VeterinarianDashboard.propTypes = {
  veterinarianName: PropTypes.string,
  appointments: PropTypes.arrayOf(
    PropTypes.shape({
      petId: PropTypes.oneOfType([PropTypes.number, PropTypes.string]).isRequired,
      appointmentId: PropTypes.oneOfType([PropTypes.number, PropTypes.string]).isRequired,
      petName: PropTypes.string.isRequired,
      species: PropTypes.string.isRequired,
      breed: PropTypes.string.isRequired,
      ownerEmail: PropTypes.string.isRequired,
      ownerContact: PropTypes.string.isRequired,
      appointmentDate: PropTypes.string.isRequired,
      appointmentTime: PropTypes.string.isRequired,
      ownerStatus: PropTypes.oneOfType([PropTypes.number, PropTypes.string]),
      veterinarianStatus: PropTypes.oneOfType([PropTypes.number, PropTypes.string]),
    })
  ),
  prescriptions: PropTypes.arrayOf(
    PropTypes.shape({
      petId: PropTypes.oneOfType([PropTypes.number, PropTypes.string]).isRequired,
      petName: PropTypes.string.isRequired,
      species: PropTypes.string.isRequired,
      appointmentId: PropTypes.oneOfType([PropTypes.number, PropTypes.string]).isRequired,
      appointmentDate: PropTypes.string.isRequired,
      appointmentTime: PropTypes.string.isRequired,
      diagnosis: PropTypes.string,
      allergies: PropTypes.string,
      treatmentPlan: PropTypes.string,
    })
  ),
  initialTab: PropTypes.oneOf(['appointments', 'prescriptions']),
  onSearchOwnerContact: PropTypes.func,
  onCancelAppointment: PropTypes.func,
  onPrescribe: PropTypes.func,
  buildPrescribeHref: PropTypes.func,
  onLogout: PropTypes.func,
  logoutHref: PropTypes.string,
  isBusy: PropTypes.bool,
};

VeterinarianDashboard.defaultProps = {
  veterinarianName: 'Veterinarian',
  appointments: [],
  prescriptions: [],
  initialTab: 'appointments',
  onSearchOwnerContact: undefined,
  onCancelAppointment: undefined,
  onPrescribe: undefined,
  buildPrescribeHref: (appointment) =>
    `/prescribe?pet_id=${appointment.petId}&appointment_id=${appointment.appointmentId}`,
  onLogout: undefined,
  logoutHref: '/logout',
  isBusy: false,
};

export default VeterinarianDashboard;
