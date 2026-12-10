<?php
require_once __DIR__.'/../shared/json_compat.php';

require_once __DIR__.'/website_request_dates.php'; if(!isset($conn)||!function_exists('permissao')){http_response_code(403);return;} ?>
<!-- Instalacoes -->

            <?php if ((permissao('perm_instalacao'))) {
                $installationCanCreateClient=permissao('perm_inscliente');
                $installationCanEdit=permissao('perm_instAlterar');
                $installationCanDelete=permissao('perm_instDeletar');
                $installationNativeExt=is_file(__DIR__.'/../../instalar_alt.hhvm')?'.hhvm':'.php';
                ?>

                <div class='col-12 mb-3 installation-highlight-target' id='solicitacoes-instalacao'>
                    <section class="mka-operation-card" data-dashboard-section="installations"><h2>Instalações pendentes</h2><p><a href="/admin/addons/busca_inteligente/instalacoes.php">Ver todas as instalações na Busca</a></p><div class="mka-operation-table"><table class='table table-sm'>
                        <thead>
                            <tr class="bg-primary text-uppercase">
                                <th class='fw-bold text-light'>Ações</th>
                                <th class='fw-bold text-light'>Instalação</th>
                                <th class='fw-bold text-light'>Nome</th>
                                <th class='fw-bold text-light'>Técnico</th>
								<th class='fw-bold text-light'>Cadastro pelo site</th> <!-- Nova coluna -->
                            </tr>
                        </thead>

                        <tbody>

                            <?php

                            $query_sis_instalacao = mysqli_query($conn, "
							SELECT id, uuid_solic, disp, nome, login, tecnico, processamento AS data_cadastro, celular, telefone, plano, endereco_res, numero_res, bairro_res, cidade_res, estado_res, visita, obs 
							FROM sis_solic 
							WHERE status = 'aberto' 
							AND (datainst <= '$nova_data_1' OR visita <= '$nova_data_1' OR datainst IS NULL) 
							ORDER BY datainst
								");
								
                            $tot_instalacoes = mysqli_num_rows($query_sis_instalacao);
 if(!$tot_instalacoes)echo '<tr><td colspan="5" class="mka-operation-empty">Nenhuma instalação pendente.</td></tr>';

                            $tot_atendimento = $tot_chamados + $tot_instalacoes;
                            $perc_chamados = $tot_atendimento > 0 ? number_format($tot_chamados / $tot_atendimento * 100, 2) : '0.00';
                            $perc_instalacoes = $tot_atendimento > 0 ? number_format($tot_instalacoes / $tot_atendimento * 100, 2) : '0.00';

                            if (permissao('perm_totais')) {
                                // The card above counts scoped installation visits, independently of website requests below.
                            }
                            echo "<script>$('#perc_instalacoes').html(\"$perc_instalacoes%\")</script>";
                            echo "<script>$('#perc_chamados').html(\"$perc_chamados%\")</script>";

                            $ccInst = 0;

                            while ($inst = mysqli_fetch_array($query_sis_instalacao)) {
                                $inst_uuid = $inst['uuid_solic'];
                                $inst_disponivel = $inst['disp'] == "sim" ? "Disponível" : "Indisponível";
                                $inst_nome = $inst['nome'];
                                $inst_login = $inst['login'];
                                $inst_tecnico = $inst['tecnico'];
								$data_cadastro = mka_website_request_date($conn,$inst['uuid_solic'],$inst['data_cadastro']) ?: 'Não registrada'; // Formata a data
                            ?>

                                <tr class='font-field' data-dashboard-installation-row tabindex="0" aria-label="Abrir informações da solicitação de instalação">
                                    <td class="mka-installation-actions-cell">
                                        <div class="mka-installation-actions" style="display:flex;flex-wrap:wrap;gap:7px;align-items:center">
                                        <?php if($installationCanCreateClient){ ?><a class="btn btn-sm btn-primary" href="/admin/cliente_ins<?=htmlspecialchars($installationNativeExt,ENT_QUOTES,'UTF-8')?>?new_install=<?=rawurlencode($inst_uuid)?>" title="Incluir cadastro de cliente a partir desta solicitação">Incluir cadastro</a><?php } ?>
                                        <?php if($installationCanEdit){ ?><a class="btn btn-sm btn-outline-primary" href="/admin/instalar_alt<?=htmlspecialchars($installationNativeExt,ENT_QUOTES,'UTF-8')?>?uuid=<?=rawurlencode($inst_uuid)?>">Agendar instalação</a><?php } ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="/admin/instalacao_info<?=htmlspecialchars($installationNativeExt,ENT_QUOTES,'UTF-8')?>?uuid=<?=rawurlencode($inst_uuid)?>" data-dashboard-installation data-installation-summary="<?=htmlspecialchars(mka_json_encode(array('Nome'=>$inst_nome,'Login'=>$inst_login,'Disponibilidade'=>$inst_disponivel,'Cadastro pelo site'=>$data_cadastro,'Plano'=>$inst['plano'],'Celular'=>$inst['celular'],'Telefone'=>$inst['telefone'],'Endereço'=>implode(' ',array_filter(array($inst['endereco_res'],$inst['numero_res'],$inst['bairro_res'],$inst['cidade_res'],$inst['estado_res']))),'Agendamento'=>empty($inst['visita'])||substr($inst['visita'],0,4)==='0000'?'Não agendado':date('d/m/Y H:i',strtotime($inst['visita'])),'Observações'=>$inst['obs']),JSON_UNESCAPED_UNICODE|mka_json_utf8_flag()),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?>">Informações</a>
                                        <?php if($installationCanDelete){ ?><form method="post" action="/admin/executar_instalacao<?=htmlspecialchars($installationNativeExt,ENT_QUOTES,'UTF-8')?>?acao=del.instalar" style="display:inline;margin:0" data-installation-delete><input type="hidden" name="idinst[]" value="<?=(int)$inst['id']?>"><input type="hidden" name="post_uuid[<?=(int)$inst['id']?>]" value="<?=htmlspecialchars((string)$inst_uuid,ENT_QUOTES,'UTF-8')?>"><button type="submit" class="btn btn-sm btn-outline-danger">Excluir</button></form><?php } ?>
                                        </div>
                                    </td>
                                    <td class=''><?php echo $inst_disponivel; ?></td>
                                    <td class=''><?=htmlspecialchars((string)$inst_nome,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?> <strong>[<?=htmlspecialchars((string)$inst_login,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?>]</strong></td>
                                    <td class=''><?=htmlspecialchars((string)$inst_tecnico,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?></td>
									<td class=''><?php echo $data_cadastro; ?></td> <!-- Exibe a data de cadastro -->
                                </tr>

                            <?php
                                $ccInst++;
                                if ($ccInst == 500) {
                                    break;
                                }
                            }
                            ?>

                        </tbody>
                    </table></div></section>
                </div>
            <?php } ?>

<script src="/admin/addons/dashboard/installation_delete.js?v=20261203-1" defer></script>
