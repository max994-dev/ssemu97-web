<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    $baseUrl = getBaseUrl();
    $config = $blackmu['payments']['revolut'];
    ?>
    <script type="text/javascript">
        function updateCredits() {
            var selectedOption = $('#priceSelect option:selected');
            $('#creditsAmount').val(selectedOption.data('credits'));
            $('#sendAmount').html(selectedOption.val());
        }

        $(function () {
            $('#priceSelect').change(updateCredits);
            updateCredits();
            $('#revolutForm').on('submit', function (e) {
                e.preventDefault();
                window.location.href = $(this).attr('action');
            });
        });
    </script>

    <div class="alert alert-info">
        <div class="alert-heading">Instructions</div>
        <p class="mb-1">Send
            <label class="label label-primary">
                <label id="sendAmount"></label>
                <?= $config['currency'] ?>
            </label> to our Revolut account <label class="label label-primary">@damyan7cfq</label> by clicking on the button
            below.
        </p>
        <p class="mb-1">In the "Note" field enter your account name
            <label class="label label-primary">
                <?= $_SESSION["username"]; ?>
            </label>
        </p>
        <p class="mb-1">We will add your credits up to 2 hours after verifying the payment.
            If you want to speed up the process please send us an email to <label
                class="label label-primary">blackmu@abv.bg</label> with your account name and transaction details.
        </p>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0 text-uppercase fw-bold">Buy Credits via Revolut</h6>
        </div>
        <div class="card-body">
            <form id="revolutForm" action="<?= $config['url'] ?>" method="GET">
                <div class="mb-3 d-flex align-items-center">
                    <label for="account" class="label label-primary me-2" style="min-width: 80px;">Account</label>
                    <input type="text" id="account" value="<? echo $_SESSION["username"]; ?>" class="form-control"
                        disabled />
                </div>
                <div class="mb-3 d-flex align-items-center">
                    <label for="price" class="label label-primary me-2" style="min-width: 80px;">Price</label>
                    <select id="priceSelect" class="form-select">
                        <? foreach ($config['pricing'] as $price => $credits): ?>

                            <option value="<?= $price ?>" data-credits="<?= $credits ?>">
                                <?= $price ?>
                                <?= $config['currency'] ?>
                            </option>
                        <? endforeach ?>

                    </select>
                </div>
                <div class="mb-3 d-flex align-items-center">
                    <label for="creditsAmount" class="label label-primary me-2" style="min-width: 80px;">Credits</label>
                    <input id="creditsAmount" type="text" value="" class="form-control" disabled />
                </div>

                <div class="mb-3 d-flex justify-content-center">
                    <button type="submit" class="btn btn-primary">Buy Credits via Revolut</button>
                </div>
            </form>
        </div>
    </div>

<? } ?>