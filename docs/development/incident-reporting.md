# PURPOSE AND DEADLINES

## REPORTING ACTIVELY EXPLOITED VULNERABILITY

This document helps you prepare reports to the ENISA CRA Single Reporting Platform in case of an actively exploited vulnerability (AVE) or severe incident affecting an identified ILIAS installation.

A vulnerability report without reliable evidence of active exploitation is handled through the regular internal vulnerability workflow. Having a high CVSS score does not, by itself, trigger mandatory CRA reporting.

## REPORTING DEADLINES

1. **Early Warning – within 24 hours**

Once an initial alert about an actively exploited vulnerability has been raised, an Early Warning must be submitted to ENISA without undue delay and no later than 24 hours after becoming aware. Submit the information that is available; do not wait for a full understanding of what happened.

2. **Notification – within 72 hours**

Investigate the case of actively exploited vulnerability or severe incident. Send a Notification including general information and an initial assessment, including known impact, affected version, and mitigation status, to ENISA without undue delay and no later than 72 hours after becoming aware.

3. **Final Report – within 14 days**

   Compile a Final Report including information on the actively exploited vulnerability and the corrective and/or mitigating measure. Submit no later than 14 days after a corrective or mitigating measure becomes available.

> **Important:** Do not use the maximum deadline as a target! Deadlines run from awareness of the actively exploited vulnerability, not from the date on which the investigation is complete.

---

# IMMEDIATE ACTIONS

These steps are to be carried out by members of the Security Group on weekdays and by the weekend on-call personnel.

1. **Save initial report**

   Preserve the original report and all available evidence. Record the exact date, time, and time zone when we first became aware of the potential actively exploited vulnerability or severe incident.

2. **Triage attack from vulnerability**

   Assess whether this is an actively exploited vulnerability or a severe incident as well as you can. Identify the affected ILIAS version, components, and known exposure if at all possible. Record uncertainties and evidence; do not delay escalation while seeking perfect certainty.

3. **Attack? Reach out**

   Write an email to security@ilias.de to reach out to the other members of the Security Group to get support.

   Call the Product Manager! Phone number can be retrieved at https://docu.ilias.de/go/dcl/18902. The Product Manager is the Assigned Representative (AR).

   If a specific component has been identified as being used for the attack, notify the responsible Code Authority.

4. **Try stopping the attack**

   Assess if and how containment or mitigation is possible and coordinate actions with the responsible Code Authority, Security Group, and Product Manager.

5. **Decide if reporting to ENISA is necessary**

   If reporting seems applicable, prepare and submit the relevant reports through the [ENISA CRA Single Reporting Platform](https://portal.cra-srp.enisa.europa.eu/) and select the coordinating CSIRT, the BSI.

6. **Save evidence of Early Warning**

   Record submission time, confirmation/reference number, submitted content, and any follow-up deadline.

---

# EARLY WARNING REPORT – WITHIN 24 HOURS

To submit a report, an EU Login is required. The Product Manager is the Assigned Representative (AR) of ILIAS and has a login. Other accounts are held by people listed at https://docu.ilias.de/go/dcl/18902 

Submit the report via the [ENISA CRA Single Reporting Platform](https://portal.cra-srp.enisa.europa.eu/), select **CSIRT Germany**, and complete the following fields as well as you can.

Provide a concise title identifying ILIAS and the nature of the case without exposing unnecessary sensitive technical details. Provide the information currently available about the vulnerability or incident and its known impact.

State what is not yet known; do not speculate or present assumptions as facts.

## Reporting fields

| Field in portal | Description according to ENISA |
|---|---|
| Title | Short, unambiguous title. |
| Summary | Facts of the case, product, known impact, and status of measures. |
| Manufacturer name | Automatically taken from manufacturer details. |
| Member States where product available | Known Member States in which the product is available. |
| Product Name / Product Version | Official name; exact versions or version ranges. |
| Product Type | CRA category: Default, Important, or Critical. |
| End of the support indicator | Has the support period ended? Yes/No. |
| Component name | Affected component, including version if applicable. |
| Mitigating measure expected shortly | Yes if an expectation is justified by a mitigation plan; otherwise No. |
| CVE ID / EUVD ID | Official identifiers, if assigned. |
| User Action able to reduce impact | Immediate user actions and prerequisites. |
| Considered sensitivity of information | Justify sensitive information and the consequences of further disclosure. |
| General information | Affected functionality, required access, and observed exploitation behaviour; no unconfirmed attribution. No complete, conclusive analysis is required. |
| Corrective or mitigating measures taken | Measures already implemented. |
| Corrective or mitigating measures that users can take | Concrete remediation, interim measures, and operational impact. |
| Description of severity / impact | Technical description, justification of severity, actual or potential impact. |
| Date and time when you become aware | Time of awareness; mark estimates as such. |
| Date and time when … occurred | Known or estimated time of occurrence; mark estimates as such. |
| Malicious actor | Confirmed findings or observed indicators; explicitly state if attribution is unknown. |

---

# NOTIFICATION REPORT – WITHIN 72 HOURS

## PREPARE 72-HOUR NOTIFICATION

- Amend the initial description with validated facts.
- Describe the affected ILIAS versions, components, and relevant configurations.
- For an actively exploited vulnerability, describe the vulnerability, available exploitation evidence, severity, impact, and known exploitation characteristics.
- For a severe incident, describe the incident, its impact on product security, the likely threat or root cause if known, and the mitigation measures applied or ongoing.
- Identify whether a corrective or mitigating measure is available or being developed.
- Clearly distinguish confirmed facts, reasonable assessments, and unknown information.
- Submit the notification and record the reference and any requested follow-up.

---

# FINAL REPORT – WITHIN 14 DAYS

## PREPARE FINAL REPORT

- Record the date and time the corrective or mitigating measure became available.
- Describe the vulnerability and the evidence of active exploitation.
- Identify affected and fixed versions and explain the corrective or mitigating measure.
- Summarise the impact and any remaining risk.
- Record relevant communications and any additional information requested by the coordinating CSIRT or ENISA.
- Submit no later than 14 days after the corrective or mitigating measure becomes available, where the CRA obligation applies.
